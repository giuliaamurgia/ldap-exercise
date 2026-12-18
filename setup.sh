#!/bin/bash
set -Eeuo pipefail

echo "=== Setup LDAP Lab ==="
echo ""

if ! docker info >/dev/null 2>&1; then
    echo "Error: Docker is not running or this user cannot access the Docker socket." >&2
    echo "Start Docker with: sudo systemctl start docker" >&2
    echo "To grant your user access: sudo usermod -aG docker \"$USER\"" >&2
    echo "Then log out and back in. The docker group grants privileges equivalent to root." >&2
    exit 1
fi

# 1. Start the LDAP container
echo "[1/8] Starting LDAP container..."
LDAP_ADMIN_PASSWORD="secret"
LDAP_IMAGE="osixia/openldap:2.6.15"
LDAP_ADMIN_PASSWORD_HASH=$(docker run --rm "$LDAP_IMAGE" run -- openldap-ctl password hash "$LDAP_ADMIN_PASSWORD")

docker run --name ldap-lab \
    -p 389:3890 \
    -p 636:6360 \
    -e OPENLDAP_BOOTSTRAP_ORGANIZATION="Universita di Torino" \
    -e OPENLDAP_BOOTSTRAP_SUFFIX="dc=di,dc=unito,dc=it" \
    -e OPENLDAP_BOOTSTRAP_DATA_ROOT_PASSWORD_HASHED="$LDAP_ADMIN_PASSWORD_HASH" \
    --detach "$LDAP_IMAGE"

# Wait for LDAP to become ready
echo "Waiting for LDAP to become ready..."
LDAP_READY=false
for attempt in {1..30}; do
    if docker exec ldap-lab ldapwhoami -x -H ldap://127.0.0.1:3890 \
        -D "cn=admin,dc=di,dc=unito,dc=it" -w "$LDAP_ADMIN_PASSWORD" >/dev/null 2>&1; then
        LDAP_READY=true
        break
    fi
    sleep 2
done

if [[ "$LDAP_READY" != true ]]; then
    docker logs --tail 50 ldap-lab >&2
    echo "Error: LDAP did not become available within 60 seconds." >&2
    exit 1
fi

# 2. Load LDAP data (organizational unit and users)
echo "[2/8] Loading LDAP data..."
docker exec -i ldap-lab ldapadd -x -H ldap://127.0.0.1:3890 \
    -D "cn=admin,dc=di,dc=unito,dc=it" -w "$LDAP_ADMIN_PASSWORD" < setup_ldap.ldif

# 3. Generate certificates
echo "[3/8] Generating CA and user certificates..."
cd certs

# Create the CA if it does not exist
if [ ! -f ca.crt ]; then
    echo "  - Creating certificate authority..."
    openssl genrsa -out ca.key 2048 2>/dev/null
    openssl req -x509 -new -nodes -key ca.key -sha256 -days 1024 -out ca.crt \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=MyLabCA" 2>/dev/null
fi

# Create the server certificate if it does not exist
if [ ! -f server.crt ]; then
    echo "  - Creating server certificate..."
    openssl genrsa -out server.key 2048 2>/dev/null
    openssl req -new -key server.key -out server.csr \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=localhost" 2>/dev/null
    openssl x509 -req -in server.csr -CA ca.crt -CAkey ca.key -CAcreateserial \
        -out server.crt -days 500 2>/dev/null
fi

# Read all users from the LDIF file
echo "  - Generating certificates for all users..."
grep "^dn: cn=" ../setup_ldap.ldif | grep "ou=people" | sed 's/dn: cn=\(.*\),ou=people.*/\1/' | while read USER_CN; do
    # Create a client certificate for the user
    USER_FILE=$(echo "$USER_CN" | tr ' ' '_' | tr '[:upper:]' '[:lower:]')
    echo "    * $USER_CN"
    
    openssl genrsa -out ${USER_FILE}.key 2048 2>/dev/null
    openssl req -new -key ${USER_FILE}.key -out ${USER_FILE}.csr \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=$USER_CN" 2>/dev/null
    openssl x509 -req -in ${USER_FILE}.csr -CA ca.crt -CAkey ca.key -CAcreateserial \
        -out ${USER_FILE}.crt -days 365 2>/dev/null
    
    # Export a browser-compatible PKCS#12 file (password: prova)
    openssl pkcs12 -export -out ${USER_FILE}.p12 -inkey ${USER_FILE}.key -in ${USER_FILE}.crt -certfile ca.crt \
        -passout pass:prova 2>/dev/null
    
    # Convert the certificate for LDAP
    openssl x509 -in ${USER_FILE}.crt -outform DER -out ${USER_FILE}.der 2>/dev/null
    USER_CERT_B64=$(cat ${USER_FILE}.der | base64 -w 0)
    
    # Create a temporary LDIF file
    cat > upload_cert_${USER_FILE}.ldif <<EOF
dn: cn=$USER_CN,ou=people,dc=di,dc=unito,dc=it
changetype: modify
add: userCertificate;binary
userCertificate;binary:: $USER_CERT_B64
EOF
    
    # Upload the certificate to LDAP
    docker exec -i ldap-lab ldapmodify -x -H ldap://127.0.0.1:3890 \
        -D "cn=admin,dc=di,dc=unito,dc=it" -w "$LDAP_ADMIN_PASSWORD" < upload_cert_${USER_FILE}.ldif
done

echo "[4/8] Certificates generated for all users"

cd ..

# 5. Build and start the Apache container with SSL
echo "[5/8] Starting Apache with SSL support..."
docker build -t ldap-webserver . 2>/dev/null

docker run --name web-server \
    --link ldap-lab:ldap-host \
    -p 80:80 \
    -p 443:443 \
    -p 9443:8443 \
    -v "$(pwd):/var/www/html" \
    -v "$(pwd)/certs:/etc/apache2/ssl" \
    -d ldap-webserver

echo ""
echo "=== Setup complete! ==="
echo ""
echo "Certificates generated in certs/:"
echo "  - test_administrator.p12 (Test Administrator, password: prova)"
echo "  - test_employee.p12 (Test Employee, password: prova)"
echo "  - ca.crt (Certificate Authority)"
echo ""
echo "Servers started:"
echo "  - HTTP:  http://localhost"
echo "  - HTTPS: https://localhost (password authentication - no certificate)"
echo "  - HTTPS: https://localhost:9443 (SSL certificate authentication - certificate required)"
echo ""
echo "To import certificates in Firefox:"
echo "  1. Authorities: Import certs/ca.crt"
echo "  2. Your Certificates: Import certs/test_administrator.p12 or certs/test_employee.p12 (password: prova)"
echo ""

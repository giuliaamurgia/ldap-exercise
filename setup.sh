#!/bin/bash

echo "=== Setup LDAP Lab ==="
echo ""

# 1. Avvia container LDAP
echo "[1/8] Avvio container LDAP..."
docker run --name ldap-lab \
    -p 389:389 \
    -p 636:636 \
    -e LDAP_ORGANISATION="Universita di Torino" \
    -e LDAP_DOMAIN="di.unito.it" \
    -e LDAP_ADMIN_PASSWORD="secret" \
    --detach osixia/openldap:latest

# Attendi che LDAP sia pronto
echo "Attendo che LDAP sia pronto..."
sleep 5

# 2. Carica dati LDAP (org unit e utenti)
echo "[2/8] Carico dati LDAP..."
cat setup_ldap.ldif | docker exec -i ldap-lab ldapadd -x -D "cn=admin,dc=di,dc=unito,dc=it" -w secret

# 3. Genera certificati
echo "[3/8] Genero certificati CA e utente..."
cd certs

# Crea CA se non esiste
if [ ! -f ca.crt ]; then
    echo "  - Creo Certificate Authority..."
    openssl genrsa -out ca.key 2048 2>/dev/null
    openssl req -x509 -new -nodes -key ca.key -sha256 -days 1024 -out ca.crt \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=MyLabCA" 2>/dev/null
fi

# Crea certificato server se non esiste
if [ ! -f server.crt ]; then
    echo "  - Creo certificato server..."
    openssl genrsa -out server.key 2048 2>/dev/null
    openssl req -new -key server.key -out server.csr \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=localhost" 2>/dev/null
    openssl x509 -req -in server.csr -CA ca.crt -CAkey ca.key -CAcreateserial \
        -out server.crt -days 500 2>/dev/null
fi

# Leggi tutti gli utenti dal file LDIF
echo "  - Genero certificati per tutti gli utenti..."
grep "^dn: cn=" ../setup_ldap.ldif | grep "ou=people" | sed 's/dn: cn=\(.*\),ou=people.*/\1/' | while read USER_CN; do
    # Crea certificato client per l'utente
    USER_FILE=$(echo "$USER_CN" | tr ' ' '_' | tr '[:upper:]' '[:lower:]')
    echo "    * $USER_CN"
    
    openssl genrsa -out ${USER_FILE}.key 2048 2>/dev/null
    openssl req -new -key ${USER_FILE}.key -out ${USER_FILE}.csr \
        -subj "/C=IT/ST=Italy/L=Torino/O=LabSecurity/CN=$USER_CN" 2>/dev/null
    openssl x509 -req -in ${USER_FILE}.csr -CA ca.crt -CAkey ca.key -CAcreateserial \
        -out ${USER_FILE}.crt -days 365 2>/dev/null
    
    # Converti per browser (password: prova)
    openssl pkcs12 -export -out ${USER_FILE}.p12 -inkey ${USER_FILE}.key -in ${USER_FILE}.crt -certfile ca.crt \
        -passout pass:prova 2>/dev/null
    
    # Converti per LDAP
    openssl x509 -in ${USER_FILE}.crt -outform DER -out ${USER_FILE}.der 2>/dev/null
    USER_CERT_B64=$(cat ${USER_FILE}.der | base64 -w 0)
    
    # Crea LDIF dinamico
    cat > upload_cert_${USER_FILE}.ldif <<EOF
dn: cn=$USER_CN,ou=people,dc=di,dc=unito,dc=it
changetype: modify
add: userCertificate;binary
userCertificate;binary:: $USER_CERT_B64
EOF
    
    # Carica certificato in LDAP
    cat upload_cert_${USER_FILE}.ldif | docker exec -i ldap-lab ldapmodify -x -D "cn=admin,dc=di,dc=unito,dc=it" -w secret
done

echo "[4/8] Certificati generati per tutti gli utenti"

cd ..

# 5. Build e avvia container Apache con SSL
echo "[5/8] Avvio Apache con supporto SSL..."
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
echo "=== Setup completato! ==="
echo ""
echo "Certificati generati in certs/:"
echo "  - giulia_murgia.p12 (Giulia Murgia, password: prova)"
echo "  - mario_rossi.p12 (Mario Rossi, password: prova)"
echo "  - ca.crt (Certificate Authority)"
echo ""
echo "Server avviati:"
echo "  - HTTP:  http://localhost"
echo "  - HTTPS: https://localhost (autenticazione password - NO certificato)"
echo "  - HTTPS: https://localhost:9443 (autenticazione certificato SSL - RICHIEDE certificato)"
echo ""
echo "Per importare il certificato in Firefox:"
echo "  1. Authorities: Importa certs/ca.crt"
echo "  2. Your Certificates: Importa certs/giulia_murgia.p12 o certs/mario_rossi.p12 (password: prova)"
echo ""

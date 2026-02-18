#!/bin/bash

echo "=== Pulizia ambiente LDAP Lab ==="

# Ferma e rimuovi container
echo "Fermo e rimuovo container..."
docker stop ldap-lab web-server 2>/dev/null
docker rm ldap-lab web-server 2>/dev/null

# Rimuovi immagine
docker rmi ldap-webserver 2>/dev/null

echo "Pulizia completata!"

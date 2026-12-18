#!/bin/bash

echo "=== Pulizia ambiente LDAP Lab ==="

# Stop and remove containers
echo "Fermo e rimuovo container..."
docker stop ldap-lab web-server 2>/dev/null
docker rm ldap-lab web-server 2>/dev/null

# Remove the image
docker rmi ldap-webserver 2>/dev/null

echo "Pulizia completata!"

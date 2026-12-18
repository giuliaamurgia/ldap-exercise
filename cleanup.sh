#!/bin/bash

echo "=== Cleaning up LDAP Lab ==="

# Stop and remove containers
echo "Stopping and removing containers..."
docker stop ldap-lab web-server 2>/dev/null
docker rm ldap-lab web-server 2>/dev/null

# Remove the image
docker rmi ldap-webserver 2>/dev/null

echo "Cleanup complete!"

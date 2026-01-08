#ldap docker
docker run --name ldap-lab \
    -p 389:389 \
    -p 636:636 \
    -e LDAP_ORGANISATION="Universita di Torino" \
    -e LDAP_DOMAIN="di.unito.it" \
    -e LDAP_ADMIN_PASSWORD="secret" \
    --detach osixia/openldap:latest

#carica org unit 
cat org_unit.ldif | docker exec -i ldap-lab ldapadd -x -D "c
n=admin,dc=di,dc=unito,dc=it" -w secret

#carica utente
cat user.ldif | docker exec -i ldap-lab ldapadd -x -D "cn=admin,dc=di,dc=unito,dc=it" -w secret

#modifica ruolo
cat add_role.ldif | docker exec -i ldap-lab ldapmodify -x -D "cn=admin,dc=di,dc=unito,dc=it" -w secret

#avvia portale
php -S localhost:8000
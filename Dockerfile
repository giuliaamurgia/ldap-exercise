FROM php:8.2-apache

# Aggiorna e installa dipendenze per LDAP e SSL
RUN apt-get update && \
    apt-get install -y libldap2-dev && \
    docker-php-ext-install ldap && \
    a2enmod ssl && \
    a2enmod socache_shmcb

# Copia la configurazione SSL personalizzata
COPY default-ssl.conf /etc/apache2/sites-available/default-ssl.conf

# Configura Apache per ascoltare sulla porta 8443
RUN echo "Listen 8443" >> /etc/apache2/ports.conf

# Attiva il sito SSL di default
RUN a2ensite default-ssl

# Imposta variabile ambiente per LDAP
ENV LDAP_HOST=ldap-host
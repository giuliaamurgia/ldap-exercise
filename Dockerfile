FROM php:8.2-apache

# Aggiorna e installa dipendenze per LDAP e SSL
RUN apt-get update && \
    apt-get install -y libldap2-dev && \
    docker-php-ext-install ldap && \
    a2enmod ssl && \
    a2enmod socache_shmcb

# Copia la configurazione SSL personalizzata
COPY default-ssl.conf /etc/apache2/sites-available/default-ssl.conf

# Attiva il sito SSL di default
RUN a2ensite default-ssl
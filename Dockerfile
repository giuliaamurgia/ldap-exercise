FROM php:8.2-apache

# Update package lists and install LDAP and SSL dependencies
RUN apt-get update && \
    apt-get install -y libldap2-dev && \
    docker-php-ext-install ldap && \
    a2enmod ssl && \
    a2enmod socache_shmcb

# Copy the custom SSL configuration
COPY default-ssl.conf /etc/apache2/sites-available/default-ssl.conf

# Configure Apache to listen on port 8443
RUN echo "Listen 8443" >> /etc/apache2/ports.conf

# Enable the default SSL site
RUN a2ensite default-ssl

# Set the LDAP host environment variable
ENV LDAP_HOST=ldap-host
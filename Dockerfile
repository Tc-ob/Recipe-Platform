FROM php:8.2-apache

# Install database drivers
RUN docker-php-ext-install mysqli pdo pdo_mysql && docker-php-ext-enable mysqli

# Enable modern URL rewrites
RUN a2enmod rewrite

# Copy the entire platform into the Apache web layer
COPY . /var/www/html/

# Secure execution permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80

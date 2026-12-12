# Crab on Railway (or any Docker host): PHP 8.3 + Apache.
# Database settings come from environment variables, see docker/railway-config.php.
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql mysqli

WORKDIR /var/www/html
COPY . /var/www/html/

# Config that reads the database from environment variables (config/config.php is git-ignored),
# plus the start-up script that sets the port and creates the tables on first run.
COPY docker/railway-config.php /var/www/html/config/config.php
COPY docker/entrypoint.sh /usr/local/bin/crab-entrypoint
COPY docker/init-db.php /usr/local/bin/crab-init-db.php
COPY docker/php.ini /usr/local/etc/php/conf.d/crab.ini

RUN rm -rf docker Dockerfile .dockerignore \
 && mkdir -p uploads \
 && chown -R www-data:www-data uploads \
 && sed -i 's/\r$//' /usr/local/bin/crab-entrypoint \
 && chmod +x /usr/local/bin/crab-entrypoint

CMD ["crab-entrypoint"]

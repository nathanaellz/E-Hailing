#!/bin/sh
# Start-up for the Crab container.
set -e

# Railway (and most hosts) say which port to listen on in $PORT.
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Wait for the database and create the tables + demo data the first time.
php /usr/local/bin/crab-init-db.php || echo "init-db: continuing without database setup"

exec apache2-foreground

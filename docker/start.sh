
#!/bin/sh
set -e

cd /var/www/html

echo "Preparing Laravel directories..."

mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

echo "Caching Laravel configuration..."

php artisan config:cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    chown www-data:www-data database/database.sqlite
fi

echo "Running database migrations..."

php artisan migrate --force

export PORT="${PORT:-3000}"

echo "Configuring nginx on port ${PORT}..."

sed "s/listen \${PORT};/listen ${PORT};/" /etc/nginx/conf.d/default.conf > /tmp/nginx-default.conf
mv /tmp/nginx-default.conf /etc/nginx/conf.d/default.conf

echo "Starting PHP-FPM..."

php-fpm -D

echo "Starting NGINX..."

exec nginx -g "daemon off;"

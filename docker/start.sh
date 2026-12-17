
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

attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 20 ]; then
        echo "ERROR: database migrations failed. Check DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD, and DATABASE_URL."
        exit 1
    fi
    echo "Database is not ready (attempt ${attempt}/20). Retrying in 3s..."
    attempt=$((attempt + 1))
    sleep 3
done

# Health checks hit exposed port 3000. Also bind $PORT when it is different.
PORT="${PORT:-3000}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "Ignoring non-numeric PORT=${PORT}; listening on 3000 only."
        PORT=3000
        ;;
esac

if [ "$PORT" != "3000" ]; then
    echo "Also listening on platform port ${PORT}..."
    awk -v port="$PORT" '
        !done && /listen 3000;/ {
            print
            print "    listen " port ";"
            done = 1
            next
        }
        { print }
    ' /etc/nginx/conf.d/default.conf > /tmp/nginx-default.conf
    mv /tmp/nginx-default.conf /etc/nginx/conf.d/default.conf
fi

echo "Starting PHP-FPM..."

php-fpm -D

echo "Starting NGINX..."

nginx -t

exec nginx -g "daemon off;"

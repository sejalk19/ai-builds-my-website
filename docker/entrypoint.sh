#!/bin/sh
set -eu

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force

attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 10 ]; then
        echo "The database did not become ready; migrations failed after 10 attempts." >&2
        exit 1
    fi

    echo "Database is not ready yet; retrying migration in 3 seconds (attempt $attempt/10)." >&2
    attempt=$((attempt + 1))
    sleep 3
done

php artisan config:cache
php artisan view:cache

exec apache2-foreground

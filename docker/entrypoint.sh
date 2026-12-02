#!/bin/sh
# Container start-up: check config, warm Laravel caches, migrate the database, serve.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set. Generate one with 'php artisan key:generate --show'." >&2
    exit 1
fi

# Config is cached at start (not build) time because it depends on runtime env vars.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# The database may still be waking up (e.g. Neon free tier compute), so retry a few times.
attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 6 ]; then
        echo "ERROR: database migration failed after $attempt attempts." >&2
        exit 1
    fi
    echo "Database not ready (attempt $attempt), retrying in 5s..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

# Demo catalog (idempotent: safe to run on every boot).
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    php artisan db:seed --force
fi

# Caches were written as root; make sure Apache's user (www-data) can read and write them.
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground

#!/bin/sh
set -e

# Render sends traffic to the port in PORT (10000 by default).
echo "Start: script is running."
PORT="${PORT:-10000}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
echo "Start: Apache will listen on port ${PORT}."

if [ -z "${DB_URL}${DATABASE_URL}" ]; then
    echo "Warning: DB_URL is empty. Check the Environment tab on Render." >&2
fi
if [ -z "${APP_KEY}" ]; then
    echo "Warning: APP_KEY is empty. Set it in the Environment tab on Render." >&2
fi
DB_STATE=missing
if [ -n "${DB_URL}${DATABASE_URL}" ]; then DB_STATE=set; fi
KEY_STATE=missing
if [ -n "${APP_KEY}" ]; then KEY_STATE=set; fi
echo "Start: PHP $(php -r 'echo PHP_VERSION;'). DB_URL is ${DB_STATE}. APP_KEY is ${KEY_STATE}."

# Wait for the database, then build the tables.
echo "Start: running migrations."
tries=0
until php artisan migrate --force; do
    tries=$((tries + 1))
    if [ "$tries" -ge 20 ]; then
        echo "Start failed: the database is not ready. Check DB_URL and that the Postgres database is available on Render." >&2
        exit 1
    fi
    echo "Start: database is not ready yet. Try ${tries} of 20. Waiting 5 seconds." >&2
    sleep 5
done
echo "Start: migrations are done."

# First staff accounts and branches (safe to run again on every start).
echo "Start: seeding staff and branches."
if ! php artisan db:seed --class=ProductionSeeder --force; then
    echo "Warning: the seed step failed. The app will start with the data that is already in the database. Read the error above." >&2
fi
echo "Start: seed is done."

echo "Start: caching the config."
if ! php artisan config:cache; then
    echo "Warning: config:cache failed. The app will load the config without the cache." >&2
    php artisan config:clear || true
fi
echo "Start: compiling the views."
if ! php artisan view:cache; then
    echo "Warning: view:cache failed. Pages will compile the views when they open." >&2
    php artisan view:clear || true
fi
chown -R www-data:www-data storage bootstrap/cache
echo "Start: caches are built. Apache is starting."

# Apache runs in the foreground so Render can see that the container is alive.
exec apache2-foreground

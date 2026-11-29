#!/bin/sh
# SCHOOL OS — Render container entrypoint.
# Runs migrations (with retries — TiDB Serverless may need to wake up), warms
# caches, links storage, then starts Apache. Runs via `sh` so no exec bit is needed.
set -e

cd /var/www/html

# Symlink public storage (logo uploads, etc.)
php artisan storage:link || true

# Migrations: retry up to 5 times, 10s apart. If they still fail, log clearly and
# start Apache anyway so the service stays up for diagnosis (pages needing the
# DB will error until migrations succeed — see README deployment notes).
MIGRATED=0
for i in 1 2 3 4 5; do
    if php artisan migrate --force; then
        MIGRATED=1
        break
    fi
    echo "SCHOOL OS: migration attempt $i failed, retrying in 10s..."
    sleep 10
done
if [ "$MIGRATED" = "0" ]; then
    echo "SCHOOL OS: WARNING — migrations did not succeed after 5 attempts. Starting web server anyway; check DB connectivity (TiDB host/port/SSL and credentials in Render env vars)."
fi

php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

exec apache2-foreground

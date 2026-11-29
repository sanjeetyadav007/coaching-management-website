#!/bin/sh
# SCHOOL OS — Render container entrypoint.
# Runs migrations (with retries — TiDB Serverless can take well over 50s to
# wake up), warms caches, links storage, then starts Apache. Runs via `sh`
# so no exec bit is needed.
set -e

cd /var/www/html

# Symlink public storage (logo uploads, etc.)
php artisan storage:link || true

# Migrations: retry up to 10 times, 15s apart (150s window). Each attempt's
# full output is logged so a persistent failure is diagnosable from the
# deploy log instead of a bare "migrations did not succeed" warning. If they
# still fail, log clearly and start Apache anyway so the service stays up
# for diagnosis (pages needing the DB will error until migrations succeed).
MIGRATED=0
for i in 1 2 3 4 5 6 7 8 9 10; do
    echo "SCHOOL OS: migration attempt $i of 10..."
    if php artisan migrate --force > /tmp/schoolos-migrate-attempt.log 2>&1; then
        cat /tmp/schoolos-migrate-attempt.log
        MIGRATED=1
        break
    fi
    echo "SCHOOL OS: migration attempt $i failed — output:"
    cat /tmp/schoolos-migrate-attempt.log
    if [ "$i" -lt 10 ]; then
        echo "SCHOOL OS: retrying in 15s..."
        sleep 15
    fi
done
if [ "$MIGRATED" = "0" ]; then
    echo "SCHOOL OS: WARNING — migrations did not succeed after 10 attempts. Starting web server anyway; check DB connectivity (TiDB host/port/SSL and credentials in Render env vars)."
fi

php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

exec apache2-foreground

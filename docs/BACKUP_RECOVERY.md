# SCHOOL OS — Backup & Recovery

How the database is backed up, verified, retained and restored, and what
to do when things go wrong. The backup commands are Phase 7
(`app/Console/Commands/BackupDatabase.php`, `VerifyBackup.php`).

## What is backed up

| Item | Method | Where |
|---|---|---|
| Database (all tables, all schools) | `backup:database` | `storage/app/backups/schoolos-YYYYMMDD-HHMMSS.sqlite` (SQLite) or `.sql` (MySQL/TiDB) |
| Uploaded files (private disk) | File copy / rsync (see below) | Same backup location or object storage |
| Environment / secrets | **Never backed up with the data.** Secrets live in the Render dashboard env vars; keep a separate, access-controlled copy. | — |

## Schedule

| Job | When | Command |
|---|---|---|
| Database backup | Daily 02:00 | `php artisan backup:database` |
| Backup verification | Daily 02:30 | `php artisan backup:verify --latest` |

Both are registered in `routes/console.php` (Laravel scheduler). On Render
the scheduler only runs if a cron job calls `php artisan schedule:run`
every minute — see `docs/DEPLOYMENT.md`. If the scheduler is not running,
backups silently do not happen: check `storage/logs/laravel.log` for the
`Backup written:` line, or run the command manually.

## How the backup works

- **SQLite (local dev):** the database file is copied under a shared read
  lock, then the copy is opened and `PRAGMA integrity_check` must return
  `ok` before the command reports success. A failed check deletes the
  bad copy and exits non-zero.
- **MySQL / TiDB (production):** `mysqldump --single-transaction
  --routines --triggers --events` runs with the password passed via the
  `MYSQL_PWD` environment variable (never on the command line, never
  logged). The dump must be non-empty and contain `CREATE TABLE` before
  it counts. If `mysqldump` is not on PATH the command fails loudly
  with instructions (install the MySQL client, or back up from the
  TiDB Cloud console).
- **Retention:** after a successful backup, files older than
  `BACKUP_RETENTION_DAYS` (default 30) are pruned. The file just created
  is never pruned. Override per run: `backup:database
  --retention-days=14` / `--no-prune`.

## Verification

```
php artisan backup:verify --latest              # newest backup in storage/app/backups
php artisan backup:verify storage/app/backups/schoolos-20261130-020000.sqlite
```

- SQLite: opens the file read-only, runs `PRAGMA integrity_check`
  (must be `ok`) and counts tables. Exit 0 = verified.
- MySQL dump: checks size, `CREATE TABLE` presence and the
  `Dump completed` marker (a missing marker is a warning, not a pass
  — treat the dump as suspect).
- A corrupt file fails verification (exit 1). Verification is tested
  end-to-end in `tests/Feature/Phase7Test.php` (good backup verifies,
  garbage file fails).

## File-storage backup

Uploads live on the `local` disk (`storage/app/private`) by default, or
on S3 when `FILESYSTEM_DISK=s3` (see `docs/INTEGRATIONS.md`).

- **Local disk (Render):** the Render filesystem is ephemeral — a
  redeploy or restart can lose `storage/app`. Copy
  `storage/app/private` off the host on the same schedule as the
  database backup (rsync to a backup host, or `aws s3 sync` to a
  private bucket). Until that copy exists, uploads are the least
  durable part of the system — this is listed in
  `docs/DELIVERY_CHECKLIST.md` as a known limitation.
- **S3:** enable versioning on the bucket; the bucket itself is the
  backup. Keep a lifecycle rule that retains old versions for 30 days.

## Restore procedures

### Restore the database (SQLite)

```bash
# 1. Stop the app (maintenance mode) so nothing writes mid-restore.
php artisan down

# 2. Keep the broken/current file, then put the backup in place.
cp database/database.sqlite database/database.sqlite.broken-$(date +%Y%m%d)
cp storage/app/backups/schoolos-YYYYMMDD-HHMMSS.sqlite database/database.sqlite

# 3. Verify, warm caches, bring the app back.
php artisan backup:verify storage/app/backups/schoolos-YYYYMMDD-HHMMSS.sqlite
php artisan config:cache && php artisan route:cache
php artisan up
```

### Restore the database (MySQL / TiDB)

```bash
php artisan down
# Drop + recreate the empty database first (mysql client):
mysql -h <DB_HOST> -P 4000 -u <DB_USERNAME> -p -e "DROP DATABASE schoolos; CREATE DATABASE schoolos;"
mysql -h <DB_HOST> -P 4000 -u <DB_USERNAME> -p schoolos < storage/app/backups/schoolos-YYYYMMDD-HHMMSS.sql
php artisan migrate --force   # no-op if the dump already matches; safe to run
php artisan up
```

TLS note: the mysql client needs `--ssl-ca` / the system CA bundle to
reach TiDB Cloud (same rule as the app — see `config/database.php`).

### Restore uploaded files

Copy the file backup back into `storage/app/private` (or re-sync the S3
bucket), then `php artisan storage:link`. File records in the database
(`documents`, `file_metadata`) reference paths — a database restore
without the matching file restore leaves broken downloads; restore
both from the same date.

## Disaster recovery

| Scenario | Recovery | Expected data loss |
|---|---|---|
| Accidental delete of a record | Restore is **not** the tool — use the audit log + correction workflows (marks/attendance/payment corrections exist). Deletes are soft-deletes where implemented. | None (no restore needed) |
| Database corruption / bad migration | Restore the newest verified backup (02:30 verification catches a bad backup the same night). | At most ~24h of writes (since the 02:00 backup) |
| Render service lost / region outage | Re-create the service from the repo (Blueprint `render.yaml`), set env vars, restore the newest backup into TiDB. | At most ~24h of writes |
| TiDB cluster lost | Restore the newest `.sql` backup into a fresh TiDB cluster, point `DB_HOST` at it, redeploy. | At most ~24h of writes |
| Secrets lost (APP_KEY, DB password) | Regenerate in the Render/TiDB dashboards. **Warning:** losing `APP_KEY` makes every encrypted value unreadable (TOTP secrets, encrypted casts) — every user must re-set up MFA. Keep `APP_KEY` in the dashboard and in a second secure store. | MFA re-setup for all users |

### Recovery checklist (when it happens)

1. Confirm the scope: what is broken, and when did the last good
   backup verify? (`backup:verify --latest`, and the 02:30 log line.)
2. Put the app in maintenance mode (`php artisan down`) so no new
   writes happen during the restore.
3. Restore the database, then the files, from the **same date**.
4. Run `php artisan migrate --force` (no-op if already current).
5. Smoke-test: home page, login as admin, one student record, one
   fee ledger, one report — all must load with real data.
6. `php artisan up`, then tell users what was restored and what (if
   anything) was lost.
7. Write down what happened and why, and fix the cause — a restore
   without a fix is a rehearsal for the next outage.

## What is NOT backed up (by design)

- The repository (GitHub is the backup for code; every deploy is a
  tagged commit on `main`).
- `APP_KEY` and provider secrets (dashboard env vars only).
- Session data (database sessions expire; users sign in again).
- The `storage/app/backups` directory itself is not committed and is
  not copied anywhere automatically — **copy it off the host**. A
  backup that only exists on the machine it backs up is not a backup.

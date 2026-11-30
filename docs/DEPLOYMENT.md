# SCHOOL OS — Deployment Guide

How SCHOOL OS gets from the repo to a running production service on
Render + TiDB Cloud, and how to operate it afterwards. Phase 7
verified the deployment path from the repo (Dockerfile, entrypoint,
`render.yaml`, health check, env vars); the live Render check itself
is done from the Render dashboard, not from this repo.

## Architecture

```
GitHub (sanjeetyadav007/coaching-management-website, branch main)
   └─▶ Render web service "school-os" (Docker, php:8.3-apache, Singapore)
         ├─▶ TiDB Cloud Serverless (MySQL protocol, ap-southeast-1, TLS only)
         ├─▶ Database sessions / cache / queue (database drivers)
         └─▶ Local disk for uploads (ephemeral — see backups)
```

- **Region:** Render Singapore, closest to the TiDB cluster
  (`ap-southeast-1`). Keep both in these regions; cross-region latency
  hurts every request.
- **Plan:** Render free tier (service sleeps when idle; first request
  after sleep is slow — that is the plan, not a bug). Upgrade the plan
  before real school use if the sleep/wake delay is unacceptable.

## What the Docker image contains

`Dockerfile` (PHP 8.3 + Apache, serves `public/`):

- System deps + PHP extensions Laravel needs, **including
  `pdo_mysql`** (TiDB/MySQL) and **`ca-certificates`** (TiDB requires
  TLS — the system CA bundle is the default `DB_SSL_CA`; see the TLS
  note below).
- Composer 2 from the official image; `composer install --no-dev`.
- Writable directories are created **before** `composer install`
  (its `package:discover` step needs `bootstrap/cache` to exist).
- `.dockerignore` excludes `.git`, `vendor/`, `node_modules/`, `.env`,
  `database/database.sqlite` — secrets never enter the image.

## First deploy (checklist)

1. **Create the Render service** from the repo (Blueprint sync with
   `render.yaml`, or the dashboard). Service name `school-os`,
   runtime Docker, region Singapore, health check path `/up`.
2. **Set the env vars in the Render dashboard** (never in the repo).
   `render.yaml` lists them all; the secrets (`sync: false`) must be
   filled in by hand:
   - `APP_KEY` — generate with `php artisan key:generate --show` and
     paste the value. **Keep a second copy somewhere safe: losing
     `APP_KEY` makes every encrypted value unreadable (TOTP secrets)
     and forces every user to re-set up MFA.**
   - `APP_URL` — the real service URL:
     `https://school-os-wp2x.onrender.com` (already in `render.yaml`).
   - `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` — from TiDB Cloud.
   - `DB_CONNECTION=mysql`, `DB_PORT=4000`, `DB_DATABASE=schoolos`.
   - `DB_SSL_CA` — leave empty to use the system CA bundle.
   - `SEED_ADMIN_PASSWORD`, `SEED_DEMO_PASSWORD` — strong values, set
     **before** the first deploy so the seeders can create the initial
     admin. There is no default password; the seeders throw without
     these.
   - `RAZORPAY_*` — leave empty until the school connects Razorpay.
   - `MAIL_MAILER=log` initially; set a real SMTP provider before
     going live with parents (otherwise no email is delivered).
3. **Deploy.** Watch the deploy log for the entrypoint output
   (see below). The first deploy runs migrations + seed.
4. **Verify:** home page returns 200 (not 500), `/up` returns 200,
   login as `admin@schoolos.local` works and forces a password change
   (seeded accounts have `must_change_password`).
5. **Create the Render cron job** for the scheduler (see below) —
   without it, backups, fee reminders and scheduled messages never run.
6. **Change the admin password**, then create the real staff accounts
   and roles (see `docs/ADMIN_GUIDE.md`).

## Entrypoint — what happens on container start

`docker/entrypoint.sh`:

1. `php artisan storage:link` (logo/uploads symlink; failure is
   non-fatal).
2. **Migrations with retries:** `php artisan migrate --force`, up to
   10 attempts 15s apart (150s window — TiDB Serverless can take well
   over 50s to wake up). Each attempt is logged. If all 10 fail, the
   container still starts Apache and logs a clear warning, so the
   service stays up for diagnosis (pages needing the DB will error
   until migrations succeed).
3. `config:cache`, `route:cache`, `view:cache`.
4. `apache2-foreground`.

Migrations are **not** run from the dashboard or by hand in
production — the entrypoint owns them. Never run `migrate:fresh` in
production (it drops every table).

## TiDB TLS — the one thing that broke the first deploy

TiDB Serverless refuses non-TLS connections
(`SQLSTATE[HY000] [1105] "Connections using insecure transport are
prohibited"`). The fix, shipped in Phase 2:

- `config/database.php` sets `PDO::MYSQL_ATTR_SSL_CA` from
  `DB_SSL_CA`, defaulting to the system bundle
  `/etc/ssl/certs/ca-certificates.crt` (installed in the Dockerfile).
- `DB_SSL_VERIFY` alone does **not** turn SSL on — the CA is what
  matters. Do not remove the CA default or the `ca-certificates`
  install.
- The mysql client used for a manual restore needs the same CA
  (`--ssl-ca`).

## Environment variables

Full list with placeholders: `.env.example`. Production list with
values/secrets: `render.yaml` (secrets are `sync: false` — set them in
the dashboard). Variables added in Phase 7:

| Variable | Value / source | Notes |
|---|---|---|
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `warning` | Production logs at warning; `debug` would fill the disk |
| `MAIL_MAILER` | `log` initially | Set a real SMTP provider before go-live |
| `MAIL_FROM_ADDRESS` | `noreply@school-os.local` | Change to the school's domain |
| `BACKUP_RETENTION_DAYS` | `30` | Backup pruning window |
| `SEED_ADMIN_PASSWORD` / `SEED_DEMO_PASSWORD` | dashboard secret | Required before first deploy |
| `RAZORPAY_*` | dashboard secret | Empty until connected |
| `FILESYSTEM_DISK` | `local` | `s3` + `AWS_*` for cloud storage |
| `SESSION_SECURE_COOKIE` | `true` | Secure cookies (Phase 3) |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `database` | No Redis on the free tier |

## Scheduler (cron)

The Laravel scheduler (`routes/console.php`) runs:

| Job | Schedule |
|---|---|
| `messages:dispatch-scheduled` | Every 5 minutes |
| `fees:send-reminders` | Daily 07:00 |
| `backup:database` | Daily 02:00 |
| `backup:verify --latest` | Daily 02:30 |

Render's web service does **not** run cron by itself. Create a
**Render cron job** (same repo, Docker) with the command
`php artisan schedule:run` on `* * * * *`. Without it, none of the
four jobs ever runs — and nothing will tell you, except the absence
of backup files and unsent reminders. Check
`storage/logs/laravel.log` for the `Backup written:` line as proof
the scheduler is alive.

## Health checks & logging

- **Health check:** Render polls `/up` (Laravel's built-in health
  endpoint, wired in `bootstrap/app.php`). It returns 200 when the app
  boots; it does not check the database. A 500 on the home page with
  `/up` at 200 means the app boots but the database is unreachable —
  check the deploy log for the migration attempts.
- **Logs:** `LOG_CHANNEL=stack` → `storage/logs/laravel.log` at
  `LOG_LEVEL=warning` in production. Render also captures the
  container's stdout/stderr (deploy log + service logs). There is **no
  external error tracker** (Sentry/Flare) wired in — errors are found
  in the Render logs. Adding one is listed as a pending improvement
  in `docs/DELIVERY_CHECKLIST.md`.
- **Debug:** `APP_DEBUG=false` in production (set in `render.yaml`).
  With debug on, error pages leak stack traces and config — the
  Phase 3 security test asserts a debug-off error page leaks nothing.
  Never turn debug on in production to "see the error" — read the
  log instead.

## Deploys after the first one

- Push to `main` → Render auto-deploys (if auto-deploy is on) or
  deploy from the dashboard. Every deploy re-runs migrations via the
  entrypoint; migrations are written to be safe to re-run.
- **Deploy rule (standing):** deploy from the Render dashboard —
  pushing to GitHub alone is not a deploy.
- Rollback: redeploy the previous commit from the Render dashboard
  (deploys list). Database migrations are not rolled back
  automatically — a migration that needs a rollback must be reversed
  by hand with a new migration, never by editing the old one.
- Downtime: the free tier restarts the container on deploy (a few
  seconds) and sleeps when idle (cold start ~30–60s on the next
  request).

## Local development (for reference)

```bash
cp .env.example .env            # then fill SEED_* (never commit .env)
php artisan migrate:fresh --seed
php artisan serve               # http://localhost:8000
php artisan test                # full suite (SQLite, ~7 min)
```

Local DB is SQLite; MySQL/TiDB config lives only in `.env.example`.
TiDB cannot be reached from the dev VM (the sandbox blocks raw TCP),
so all local testing is on SQLite — a live-DB check needs Render.
Dev-VM caveat: PHP/Composer installed via apt do **not** survive a VM
restart (reinstall `php-cli` + Composer); production is unaffected —
PHP is baked into the Render Docker image.

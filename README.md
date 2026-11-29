# SCHOOL OS — Premium Enterprise School Management Platform

SCHOOL OS is a modular, multi-school, multi-campus School ERP built with
**Laravel 13 (PHP 8.3)**, Bootstrap 5, vanilla JavaScript, Lucide icons and
Chart.js. It is developed in 7 phases; this repository currently contains
**Phase 1 — Foundation, Brand Identity & Design System**.

> **Status: Phase 1 complete.** Phases 2–7 are planned and tracked in
> `docs/PHASES.md` (to be added as each phase lands). Nothing in this repo
> claims a feature that has not been implemented and tested.

## What Phase 1 delivers

- **Application shell** — collapsible sidebar with nested, permission-aware
  menus, top navigation, working global search, notification centre, user
  profile menu, breadcrumbs, quick actions, light/dark theme switcher,
  responsive mobile navigation.
- **Design system** — CSS tokens (colours, type, spacing, radius, shadows),
  17 reusable Blade components (buttons, inputs, tables, modals, drawers,
  toasts, skeletons, empty states, …) and a live showcase at `/design-system`.
- **Database architecture** — UUID primary keys, foreign keys + indexes, soft
  deletes, multi-tenant organisation → school → campus scoping. Tables for
  organisations, schools, campuses, users, roles, permissions, user-role
  assignments, academic sessions, departments, classes, sections, subjects,
  audit logs, system settings, file metadata, school events, notifications —
  plus minimal foundation tables for students, employees, attendance and fees
  so the dashboard reads real data (full modules arrive in Phases 2–4).
- **School configuration centre** (`/settings`) — school profile + logo,
  contact/registration details, academic year + session dates, working days,
  timings, holidays, timezone, currency (INR default), date format, receipt /
  admission numbering, student + employee ID formats, class + grading config.
  Everything saves to the database with server-side validation.
- **Dashboard** (`/dashboard`) — real database-backed metrics only: total
  students / teachers / employees / classes, today's attendance, today's
  admissions, fee collection + outstanding fees (this session), recent
  activity, upcoming events, 7-day attendance trend and 6-month fee trend.
  Empty states render honestly when there is no data — no invented numbers.
- **Minimal login** (full auth system is Phase 2) — email/password login and
  logout so the shell has a real signed-in user. No forgot-password, MFA or
  login history yet.
- **Render deployment files** — `Dockerfile` (PHP 8.3 + Apache, migrations on
  startup) and `render.yaml` (Singapore region, free plan). Secrets live in
  the Render dashboard, never in this repo.

Modules not yet built (Students, Attendance, Fees, Exams, HR, Library,
Transport, Hostel, Inventory, Reports) link to honest "Coming in Phase N"
pages — there are no dead links and no fake module UIs.

## Quick start (local development)

```bash
composer install
cp .env.example .env
php artisan key:generate
SEED_ADMIN_PASSWORD='choose-a-strong-password' php artisan migrate:fresh --seed
php artisan serve
```

Open http://localhost:8000 and sign in with the seeded admin account
(`admin@schoolos.local` + the `SEED_ADMIN_PASSWORD` you set). The seeder
creates a generic demo school ("Demo Public School") with demo students,
employees, attendance and fee records so the dashboard is demonstrable.

Local development uses SQLite by default (zero setup).

## Production database (MySQL / TiDB Cloud)

The brief specifies MySQL 8.4; the supplied production database is
**TiDB Cloud** (MySQL-compatible protocol, `schoolos` database). Configure
it in your real `.env` (never commit `.env`):

```env
DB_CONNECTION=mysql
DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=schoolos
DB_USERNAME=<your-tidb-username>
DB_PASSWORD=<your-tidb-password>
DB_SSL_CA=
DB_SSL_VERIFY=true
```

TiDB requires SSL; `config/database.php` wires `DB_SSL_CA` /
`DB_SSL_VERIFY` into the PDO MySQL options. See `.env.example` for the full
template with placeholder values only.

## Deployment (Render)

1. Push this repo to GitHub.
2. In the Render dashboard, create a **new Web Service** from the repo
   (or sync the Blueprint in `render.yaml`).
3. Region: **Singapore** (closest to the TiDB cluster in ap-southeast-1).
   Plan: Free. Runtime: Docker.
4. Set env vars in the Render dashboard: `APP_KEY` (generate with
   `php artisan key:generate --show`), `APP_URL`, `DB_HOST`, `DB_PORT`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSL_CA` (optional).
5. On container start, `docker/entrypoint.sh` runs migrations (5 retries,
   10s apart — TiDB Serverless may need to wake up), warms caches and
   starts Apache. Health check: `/up`.

## Tests

```bash
php artisan test
```

Phase 1 tests cover: guest redirect to login, login success/failure,
dashboard rendering with real seeded metrics, settings save + validation,
global search, placeholder pages, and the dashboard JSON API.

## Project layout

- `app/Models` — Eloquent models (UUID PKs, relationships)
- `app/Http/Controllers` — Dashboard, Settings, Auth, Search, Notifications, Profile, Placeholder
- `app/Services` — `DashboardService` (real metrics), `SettingsService`, `MenuService`
- `config/schoolos.php` — sidebar menu, class levels, currencies, grading scales, defaults
- `database/migrations` + `database/seeders` — schema + demo seed data
- `public/css` — `tokens.css`, `components.css`, `app.css` (design system)
- `public/js/app.js` — theme, sidebar, search, notifications, toasts, modals
- `resources/views` — layouts, 17 Blade components, dashboard/settings/auth pages
- `docs/` — phase plans and decisions (added per phase)

## License

Proprietary — SCHOOL OS is a commercial product in development.

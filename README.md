# SCHOOL OS — Premium Enterprise School Management Platform

SCHOOL OS is a modular, multi-school, multi-campus School ERP built with
**Laravel 13 (PHP 8.3)**, Bootstrap 5, vanilla JavaScript, Lucide icons and
Chart.js. It is developed in 7 phases; this repository contains **all 7
phases, complete** — foundation, auth/RBAC, academics, fees & finance,
examinations/HR/payroll/operations, communication/reporting/analytics, and
security/integrations/QA/production launch (Phase 7).

> **Status: all 7 phases complete.** Tracked in `docs/PHASES.md`.
> Nothing in this repo claims a feature that has not been implemented and
> tested. What is *not* production-ready yet is listed honestly in
> `docs/DELIVERY_CHECKLIST.md` (live Render/TiDB verification, scheduler
> cron job, SMTP and payment providers, off-host file backup) — those are
> deployment steps, not missing code.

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
- **Minimal login** — email/password login and logout (superseded by the
  full Phase 2 auth system below).
- **Render deployment files** — `Dockerfile` (PHP 8.3 + Apache, migrations on
  startup) and `render.yaml` (Singapore region, free plan). Secrets live in
  the Render dashboard, never in this repo.

## What Phase 2 delivers

- **Authentication** — secure login with failed-attempt tracking and lockout
  (5 failures → 15-minute lockout), logout, forgot-password + reset via the
  Laravel password broker (local mail driver is `log`, so reset links are
  written to `storage/logs/laravel.log`), secure password change, session
  management (list/revoke, including revoking all other sessions), login
  history page, account activation/deactivation, and optional TOTP MFA
  (RFC 6238, QR setup, code challenge on login). Session expiry follows
  `SESSION_LIFETIME` (120 min).
- **RBAC with Spatie Laravel Permission 8.5** — the Phase 1 roles/permissions
  tables (UUID ids) are now Spatie's tables: `role_has_permissions`,
  `model_has_roles`, `model_has_permissions`. 18 default roles, 21 modules × 9
  permission levels (view/create/edit/delete/approve/reject/export/print/manage
  = 189 permissions), custom role creator, server-side enforcement via Spatie
  `permission:` route middleware + policies on every route. The sidebar only
  shows items the user may actually use. Scoping: school/campus via the user
  record, class/section via teacher assignments + class-teacher links, and
  parents see only children linked to their account (enforced in queries and
  policies, not just in the UI).
- **Students (full SIS)** — registration with auto-generated admission number
  (`ADM-YYYY-NNNN`) and student ID (`STU-YYYY-NNNN`), photo upload, personal /
  contact / address / previous-school / medical (restricted: only senior staff,
  class teacher and admission officer can view it) / emergency contacts, house,
  status. Profile with 11 tabs — fees and attendance show real records,
  examinations/homework/discipline show honest empty states (Phases 3/5).
  Duplicate detection (same name + DOB + parent phone, with explicit
  "create anyway" override). Bulk import/export via Laravel Excel (template
  download, per-row failures reported, duplicates skipped), advanced filters,
  transfer, withdrawal, promotion, alumni, printable QR-coded ID card
  (endroid/qr-code SVG).
- **Admission CRM** — enquiry/lead registration, follow-up notes, application
  form, verification, entrance assessment, approve/reject, waiting list,
  admission fee note, and enrolment that creates the student record plus
  linked parent records in one transaction. Funnel analytics are real counts.
- **Parents** — profiles with multiple children, guardian relationships,
  contact/emergency info, communication preferences, optional login accounts
  (Parent/Guardian role). A parent account is server-side restricted to its
  linked children on every student route/query.
- **Teachers & employees** — registration with staff ID (`EMP-YYYY-NNNN`),
  qualifications, experience, department, designation, joining/leaving dates,
  contract info, employment status, linked login account, and class/subject
  assignment (including class-teacher assignment on sections).
- **Classes & sections** — academic sessions (create/activate/close; one
  current session; closing preserves history), Nursery–Class 12 classes,
  sections with capacity + room + class teacher, subject allocation with
  teacher, class lists.
- **Users & roles admin** — user CRUD, role assignment, activation toggle,
  custom role creator with per-module permission matrix.

Phase 3 (Academics, Timetable, Attendance, Homework, Discipline, Session
Rollover) is built. Phase 4 (Fees & Finance ERP) is built. Phase 5
(Examinations, HR, Payroll, Transport, Library, Hostel, Inventory,
Certificates) is built. Phase 6 (Communication, Reporting, Analytics &
Automation) is built, including the central reporting centre. Phase 7
(Security, Integrations, QA & Production Launch) is built — see below.
There are no dead links and no fake module UIs.

## Phase 3 — Academics, timetable & attendance engine

- Academic session engine: multiple sessions, activation (exactly one
  current), closure, and a rollover workflow that writes a
  `student_academic_history` row *before* moving each student, so promotion
  never overwrites historical records.
- Academics: subject groups, syllabus chapters, learning objectives, lesson
  plans, class diaries, academic calendar (holidays + school events),
  academic progress tracking.
- Timetable: period/classroom configuration, class + teacher timetables,
  conflict detection that blocks double-booked teachers and rooms,
  substitute teachers, publishing, printable timetables.
- Attendance: manual marking, QR / ID-card check-in, corrections with
  approval, locking, late/early tracking, percentage maths, low-attendance
  alerts, analytics, CSV export. Face/biometric attendance is
  **integration-ready only** — consent records + settings, clearly labelled
  "Not connected"; no provider is configured and none is pretended.
- Homework: creation, due dates, attachments (allowlisted types, private
  storage), submissions, grading, pending lists, parent visibility limited
  to their linked children.
- Discipline & wellbeing: behaviour records, incidents, actions, counselling,
  follow-ups, parent communication, restricted notes visible only to senior staff.
- Student self-view: `students.user_id` links a student record to its login
  account; a signed-in Student sees only their own record.

Security (Phase 3 pass): no default seed passwords (seeders fail loudly
without `SEED_ADMIN_PASSWORD` / `SEED_DEMO_PASSWORD`), forced password
change on first login, server-side school scoping on every controller,
no privilege escalation via role assignment, security headers, secure
session cookies in production, allowlisted uploads on private storage
with authorised downloads. See `docs/PHASES.md` and
`tests/Feature/SecurityTest.php`.


## Phase 4 — Fees & Finance ERP

- Fee structure: 13 configurable fee heads (admission, tuition, monthly,
  annual, development, computer, examination, library, activity, transport,
  hostel, laboratory, miscellaneous) with class-wise, section-wise,
  student-specific and session-wise fees; monthly / quarterly / half-yearly /
  annual / one-time / custom-installment plans.
- Monthly demand-generation engine: session-wise schedules, configurable due
  dates, student-specific schedules, installment generation, pending-demand
  tracking, automatic outstanding calculation, late-fee rules (flat, per-day,
  percentage) with grace periods, and approved-concession application.
  Duplicate demands are prevented by a database unique constraint
  (school, student, fee head, billing period, installment) — a second
  generation run is a no-op, proven by test.
- Payment management: cash, UPI, bank transfer, cheque, online gateway and
  other methods; full, partial and advance payments; one payment across
  several fee heads; verification (cheques stay pending until verified),
  cancellation (receipt stays VOIDED, number never reused), refunds with
  approval workflow and audit trail, payment history, receipt PDF + print.
  Transaction-safe, idempotent (double-submit with the same key creates
  exactly one payment — proven by test). All money is integer paise.
- Concessions & scholarships: percentage + fixed, sibling, staff-child,
  scholarships, financial assistance — approval must come from someone
  other than the requester (enforced in service, policy and tests).
- Student fee ledger: opening balance, demands, payments, discounts,
  adjustments, refunds, late fees, outstanding and closing balances, all
  computed from real records; reports agree with the ledger (tested).
- Parent fee portal: linked children only (server-side), fee structure,
  monthly demands, outstanding fees, payment history, concessions, due
  dates, receipt downloads, in-app payment reminders; online payment via
  Razorpay when connected, otherwise a clear "Not connected" state.
- Financial reporting: daily/monthly/session-wise collection, class-wise,
  fee-head-wise, student ledger, outstanding, defaulter, concession, refund,
  payment-method, late-fee and advance reports — session/month/class/section/
  date filters, pagination, CSV / Excel / PDF export.
- Accounting (double-entry, balanced): chart of accounts, income/expense/
  cash-and-bank accounts, journal + payment/receipt/expense vouchers,
  general ledger, trial balance (must balance — tested), profit & loss,
  balance sheet, cash flow, bank reconciliation. Demands are never income:
  only cash actually received is posted.
- Expense management: categories mapped to expense accounts, vendor details,
  bills/invoices, approval (not by the requester), payment status,
  attachments (allowlisted types, private disk, authorised download),
  monthly expense reports. Paying posts a balanced journal entry.
- Razorpay: order creation, server-side signature verification, webhook
  handling (signature-verified, idempotent), failed-payment handling,
  refund handling, reconciliation view. **Integration-ready and labelled
  "Not connected" until credentials exist** — keys come from the environment
  only, never stored in the repo; no card details are ever stored.

## Phase 5 — Examinations, HR, payroll & school operations

- Examinations: categories (unit/monthly/half-yearly/annual/practical),
  exams per class/section/session, subjects with max + passing marks, exam
  dates/times, room allocation (double-booking guard), invigilator
  allocation, marks entry, marks verification, result publishing.
- Result engine: totals, aggregate, percentage, grade + GPA from the
  school's configurable grade scale, competition ranks (ties share a rank),
  pass/fail, attendance summaries. Published results change only through
  the correction workflow (request → approve/reject, with audit trail).
- Report cards: on-screen + printable PDF with school branding, student
  details, subject-wise marks, total, percentage, result, attendance,
  teacher + principal remarks, signature areas.
- HR: designations, recruitment (postings, applications, interviews),
  contracts, staff attendance, leave management (balances, approval
  deducts the balance), appraisals, resignation/exit with clearance.
- Payroll: salary structures (fixed / % -of-basic components), monthly
  runs (process → approve → paid; processor cannot approve their own run),
  traceable payslips with full breakdowns, PDF payslips, monthly reports,
  salary history. Statutory rates (PF, ESI, professional tax, TDS slabs)
  are editable settings, never hardcoded. All money is integer paise.
- Transport: vehicles, drivers + licences, routes + stops, capacity-checked
  student allocation (raises a transport-fee demand when the route has a
  fee), maintenance/fuel/insurance records, transport attendance, GPS
  tracking page labelled "Not connected" (no fake live tracking).
- Library: catalogue (ISBN, author, publisher), inventory, members,
  issue/return/renewal, reservations, overdue tracking; overdue fines post
  into the student's fee ledger as a Library Fine demand.
- Hostel: hostels, rooms, beds, capacity-enforced allocation (never
  over-allocates), attendance, warden assignment, visitors, maintenance.
- Inventory & procurement: categories, items + stock + reorder levels,
  vendors, purchase requests/orders (goods receipt raises stock), stock
  adjustments, issue/return, asset register + allocation + maintenance,
  low-stock alerts.
- Certificates: bonafide, transfer, leaving, character, study, fee,
  admission, custom — configurable templates, unique numbers (never
  reused), public verification lookup, PDF generation, revocation.
- `FeePaymentService::applyAdvance` now has a route + button (Phase 4 gap
  closed).

## Phase 6 — Communication, reporting, analytics & automation

- Communication centre: announcements, circulars, class-wise notices,
  individual + bulk messages, scheduled messages (queued on the database
  queue, dispatched by `messages:dispatch-scheduled`), message templates
  with placeholders, per-message delivery status and communication history.
  In-app notifications extend the existing centre; email goes through
  Laravel mail (log driver locally). SMS / WhatsApp / push are
  integration-ready only — a provider settings page shows connection status
  and an error log, labelled "Not connected"; no credentials exist and none
  are invented. A pasted provider key is never stored — it only flips the
  `comm.{channel}.configured` flag; the key itself must live in the server
  environment.
- Automated notification engine: configurable rules (trigger + conditions +
  actions) for student absent, fee due, fee overdue, payment successful,
  result published, homework assigned, leave approved and admission
  approved — all wired into the real controllers/services that raise those
  events. Per-user notification preferences (channels + per-event toggles)
  and a delivery log for every attempted delivery.
- Role analytics dashboards, all from real queries via the extended
  `DashboardService` (no second dashboard service, no hardcoded numbers):
  Super Admin, Principal, Accountant (collections, outstanding, defaulters,
  refunds, income/expense, cash & bank — no payroll detail), Teacher (only
  assigned classes), Parent (only linked children), Student (own record).
- Reporting centre: 40 reports in 6 categories (Student, Attendance,
  Financial, Academic, HR, Operational), each with date range, session,
  campus, class/section and module filters, sorting, pagination, CSV /
  Excel / PDF export and printing. Financial reports reuse the Phase 4
  `ReportService` so the centre and the Fees module agree. Parent access is
  category-gated (student/attendance/financial rows scoped to linked
  children; HR payroll is forbidden).
- Workflow automation engine: configurable rules (trigger, conditions,
  actions, execution history, failure logs, retry with `next_retry_at`),
  seeded with the brief's example rules — attendance below 75% notifies
  class teacher + parent; monthly fee overdue sends a reminder; admission
  approved creates the enrolment (wires the existing enrol, does not
  duplicate it); leave approved updates the leave balance (wires the
  existing `LeaveService`); a passing student is marked promotion-eligible.
- Global search: students, parents, teachers, employees, receipts,
  admissions, classes, documents, payments, transactions — every result
  gated by the signed-in user's permissions and school scope (a parent
  finds only linked children; cross-school results never leak).
- Calendar & events: a real month-grid calendar fed by `SchoolEvent`
  records, exam schedules and holidays — not a static mock.

## Phase 7 — Security, integrations, QA & production launch

- **MFA recovery codes** — 8 one-time codes generated at TOTP setup,
  shown exactly once, stored only as bcrypt hashes; each works once at
  the login challenge and is then dead. Regeneration invalidates all
  previous codes. Recovery-code use is audit-logged.
- **TOTP secret encrypted at rest** — the secret is stored with
  Laravel's `encrypted` cast (APP_KEY), never plaintext; the Phase 7
  migration encrypts any legacy plaintext values in place.
- **Authorisation tests for every major module** — a role-less user
  gets 403 on all 35 module index pages; cross-school IDOR gets
  403/404 on Phase 4–6 records (fee payment, report card, payslip,
  certificate, transport route, hostel, inventory item, library book).
- **Audit system hardened** — audit logs are append-only (no
  update/delete routes *and* a model-level guard that refuses
  update/delete attempts, tested). Missing audit calls added:
  role/permission changes, user role assignment, attendance
  correction request + approval, marks changes (old/new values),
  concession requests, manual journal entries, bank reconciliations,
  expense approve/reject/pay.
- **Backup & recovery** — `backup:database` (SQLite copy +
  `integrity_check`, or `mysqldump` for MySQL/TiDB) and
  `backup:verify` (integrity + completion checks), scheduled daily
  02:00 / 02:30 with 30-day retention pruning; full procedures in
  `docs/BACKUP_RECOVERY.md`. Also fixed: the Phase 6 commands
  (`messages:dispatch-scheduled`, `fees:send-reminders`) existed but
  were never scheduled — they are wired in `routes/console.php` now.
- **Integrations hub** (`/integrations`) — one settings area for all
  ten integrations (Razorpay, UPI, SMS, email, WhatsApp, QR,
  biometric, face recognition, GPS, cloud storage), each with settings
  link, honest status (Connected / Not connected / Error) and error
  log. Credentials live in the environment only, never in the DB or
  the repo. With no credentials, every provider honestly reads
  "Not connected" (QR is the only built-in "Connected"). See
  `docs/INTEGRATIONS.md`.
- **Accounting concurrency fix** — journal entry numbers now come
  from a per-school counter row (locked inside the posting
  transaction) instead of `count() + 1`; the unique index remains as
  backstop.
- **QA battery** — 31 new Phase 7 tests (169 total, all passing):
  the four end-to-end chains (attendance → parent notification;
  demand → payment → receipt → ledger → accounting; exam → marks →
  result → report card → parent portal; employee → attendance →
  leave → payroll), measured performance (500-student list 0.54s,
  bulk attendance for 50 in 0.28s, monthly fee generation for 500
  students in 1.9s, 500-student CSV export in 0.16s — SQLite, dev
  VM), CSRF exemption audit (only the signature-verified Razorpay
  webhook), and the scheduler inventory. Full report:
  `docs/TEST_REPORT.md`.
- **Bugs found & fixed by the Phase 7 sweep** — `fees/payment-show`
  rendered a 500 for every payment (`@endif@endcan` left `@endcan`
  uncompiled; the same pattern Phase 5 fixed in 16 other views, this
  one was missed); the integrations hub passed an `errors` array that
  collided with Laravel's shared `$errors` bag; the email status
  treated the `array` mailer as connected.
- **Docs** — `docs/DEPLOYMENT.md` (Render + TiDB, TLS fix, scheduler
  cron, env vars), `docs/ADMIN_GUIDE.md`, `docs/USER_MANUAL.md`,
  `docs/TEST_REPORT.md`, `docs/DELIVERY_CHECKLIST.md` (with the
  honest production-ready verdict and known limitations),
  `docs/ROLE_PERMISSION_MATRIX.md` (generated from live Spatie data:
  18 roles × 297 permissions).
- **Known limitations, decided explicitly** — hostel fees are manual
  demands only; payroll keeps its school-wide default structure for
  structure-less employees (by design, tested); biometric / face /
  GPS / SMS / WhatsApp / Razorpay / S3 are integration-ready and
  "Not connected" until real credentials exist; file-storage backup
  off-host is not automated; no external error tracker is wired; live
  TiDB/Render verification and a real-browser responsive pass are
  still to be done. See `docs/DELIVERY_CHECKLIST.md` §8.

## Quick start (local development)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed   # requires SEED_ADMIN_PASSWORD + SEED_DEMO_PASSWORD in .env (see below)
php artisan serve
```

Open http://localhost:8000 and sign in with the seeded admin account
(`admin@schoolos.local` + the `SEED_ADMIN_PASSWORD` you set). The seeder
creates a generic demo school ("Demo Public School") with demo students,
employees, attendance and fee records so the dashboard is demonstrable.
Demo accounts for testing RBAC scoping (passwords from `SEED_DEMO_PASSWORD`):
`parent@schoolos.local` (Parent/Guardian, linked only to demo student Aarav Sharma),
`teacher@schoolos.local` (Teacher, assigned to Class 1 English) and
`student@schoolos.local` (Student, linked to Aarav Sharma).

## Seeding & first admin (security)

`SEED_ADMIN_PASSWORD` and `SEED_DEMO_PASSWORD` are **required** to seed.
The seeders refuse to run without them — there is no default password and
nothing is ever printed to the console. (In the `testing` environment only,
a per-run random password is used instead, never printed.)

- Local: set both in your `.env` (gitignored), then `php artisan migrate:fresh --seed`.
- Render (production): set both as environment variables in the Render
  dashboard, then run `php artisan migrate:fresh --seed` from a Render shell.
  The live database currently has no users; do not create any live account
  outside this process.
- The seeded admin must change its password on first login
  (`must_change_password`); every other page redirects to the change-password
  screen until it is changed. A password reset also clears the flag.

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
5. On container start, `docker/entrypoint.sh` runs migrations (10 retries,
   15s apart — TiDB Serverless can take well over 50s to wake up), warms caches and
   starts Apache. Health check: `/up`.

## Tests

```bash
php artisan test
```

Full suite (2026-11-30): **169 passed, 1,232 assertions** — 138 baseline
(Phases 1–6) + 31 Phase 7 tests (MFA recovery codes, encrypted TOTP
secret, audit-log immutability, authorisation per module, backup
commands, integration status honesty, the four end-to-end chains,
measured performance timings, scheduler inventory). Full results and
the smoke-test crawl in `docs/TEST_REPORT.md`.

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

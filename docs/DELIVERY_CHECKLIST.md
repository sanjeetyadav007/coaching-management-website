# SCHOOL OS — Final Delivery Checklist

Phase 7 — the final phase. All 7 phases complete. This checklist is
the delivery record: what was delivered, where it lives, what was
measured, and what is knowingly not done.

## 1. Complete working School ERP

| Area | Status | Notes |
|---|---|---|
| Foundation, design system, dashboard | ✅ Done (Phase 1) | `sos-*` components, real-data dashboard |
| Auth, users, roles, school management | ✅ Done (Phase 2) | Login lockout, reset, TOTP MFA (+ Phase 7 recovery codes), 18 roles |
| Academics, timetable, attendance, homework, discipline | ✅ Done (Phase 3) | + security pass (seed passwords, RBAC, isolation, headers, uploads) |
| Fees & finance | ✅ Done (Phase 4) | Paise money, duplicate-proof demands, idempotent payments, double-entry accounting, Razorpay "Not connected" |
| Exams, HR, payroll, transport, library, hostel, inventory, certificates | ✅ Done (Phase 5) | Result engine, leave/payroll, capacities enforced, unique certificate numbers |
| Communication, reporting, analytics, automation, search, calendar | ✅ Done (Phase 6) | 40 reports, 8 notification rules, 5 automation rules |
| Security hardening, audit, backup, integrations, QA, launch docs | ✅ Done (Phase 7) | This phase — see below |

Codebase scale (measured 2026-11-30): 48 migrations, 148 tables,
133 models, 32 services, ~470 routes, 216 Blade views, 7 phases.

## 2. Database schema and migrations

- `database/migrations/` — 48 migration files, all runnable from
  scratch: `php artisan migrate:fresh --seed` exits 0 (verified in
  every phase, most recently Phase 7).
- No migration is ever edited after it ships; changes are new
  migrations. The Phase 7 migration
  (`2026_11_30_000045_create_phase7_tables.php`) also encrypts legacy
  plaintext TOTP secrets in place.
- Schema notes: UUID primary keys throughout; unique constraints
  where duplicates would corrupt data (fee demand per student/head/
  period/instalment; journal entry per school/entry number; payroll
  run per school/month; exam marks per subject/student; bed per room).

## 3. Role and permission matrix

- `docs/ROLE_PERMISSION_MATRIX.md` — **generated from the live
  Spatie data** by `php artisan schoolos:permission-matrix`
  (never hand-typed). 18 roles × 297 permissions.
- Regenerate after any seeder change: `php artisan
  schoolos:permission-matrix`.
- Summary: Super Admin 297 · School Admin 295 · Principal 119 ·
  Vice Principal 91 · Academic Coordinator 62 · Accountant 30 ·
  Admission Officer 18 · Fees Manager 26 · HR Manager 31 ·
  Class Teacher 26 · Teacher 23 · Hostel Warden 13 · Librarian 12 ·
  Receptionist 10 · Transport Manager 12 · Auditor 66 ·
  Parent/Guardian 17 · Student 18.

## 4. Integration documentation

- `docs/INTEGRATIONS.md` — all ten integrations (Razorpay, UPI, SMS,
  email, WhatsApp, QR, biometric, face recognition, GPS, cloud
  storage) with settings pages, honest status rules and credential
  handling. One hub in the app: **Integrations** (`/integrations`).
- Status honesty is tested: with no credentials configured, every
  provider reads "Not connected" (QR is the only built-in
  "Connected").

## 5. Deployment guide

- `docs/DEPLOYMENT.md` — Render + TiDB Cloud: first-deploy
  checklist, Dockerfile/entrypoint, the TiDB TLS fix (do not
  regress), env vars (`render.yaml`), scheduler cron job, health
  checks, logging, deploy/rollback rules.
- Verified from the repo in Phase 7 (Dockerfile builds with
  `pdo_mysql` + `ca-certificates`; entrypoint retries migrations
  10×15s; `/up` health check; `APP_DEBUG=false`). **Live Render
  verification is a separate step, done from the Render dashboard
  (not by the Phase 7 builder).**

## 6. Administrator guide

- `docs/ADMIN_GUIDE.md` — setup order, roles, admissions, attendance,
  the money rules, exams, HR/payroll, operations, communication,
  audit log, backups, session rollover.
- `docs/USER_MANUAL.md` — parents, students, teachers, accountants,
  HR, librarians, transport managers, wardens.

## 7. Test report

- `docs/TEST_REPORT.md` — the full QA battery: functional, the four
  end-to-end chains, security, performance (measured timings),
  responsive (method documented honestly), and the smoke-test crawl.
- Suite: **169 tests, 1,232 assertions, all passing** (138 baseline +
  31 Phase 7). `php -l` clean on every touched file;
  `migrate:fresh --seed` exits 0.

## 8. Known limitations and pending integrations

Decided explicitly in Phase 7 (fix-if-small-and-safe, otherwise list
with the reason):

| # | Item | Decision / reason |
|---|---|---|
| 1 | Hostel fees are manual demands only (no auto demand on allocation) | **Listed, not fixed.** Transport auto-raises its fee; hostel does not. This is a feature (a demand rule + settings UI), not a bug fix — needs a product decision on which fee head/plan applies per hostel. Workaround: raise the demand by hand (Fees → Demands). |
| 2 | Payroll assigns school-wide default structures to structure-less employees | **Kept deliberately.** The Phase 5 regression test requires it, and it is the documented behaviour (assign an explicit structure to override). Changing it would silently drop employees from payroll runs. Documented in the Admin Guide. |
| 3 | Biometric attendance devices / face recognition | **Pending integration.** Consent records + settings exist; no provider is connected and no live attendance is taken from a device. Wiring a provider's sync is pending work. |
| 4 | GPS tracking | **Pending integration.** Provider + key flag can be saved; no live positions are fetched. Wiring a provider's tracking API is pending work. |
| 5 | SMS / WhatsApp / push providers | **Pending credentials.** Pipeline, templates, rules and honest "Not connected" states are built; no provider account exists. Connect one (docs/INTEGRATIONS.md) to enable. |
| 6 | Razorpay / UPI online checkout | **Pending credentials.** Fully built; shows "Not connected" until `RAZORPAY_*` exist. Manual UPI/cash recording works today. |
| 7 | Cloud storage (S3) | **Pending credentials.** Local disk is the default; set `FILESYSTEM_DISK=s3` + `AWS_*` to switch. |
| 8 | File-storage backup | **Partial.** The database backup is automated + verified; uploads on the local disk are **not** copied off the host automatically. Copy `storage/app/private` on the same schedule (see docs/BACKUP_RECOVERY.md). Render's filesystem is ephemeral. |
| 9 | Error monitoring | **Not wired.** Errors are found in Render logs / `laravel.log`. No Sentry/Flare integration exists yet. |
| 10 | Live TiDB / live Render verification | **Not done from this VM** (sandbox blocks raw TCP; no Render work in this phase). The app is tested on SQLite locally; the live-DB + live-home-page check is a separate step for the deployer. |
| 11 | Concurrent users (load test) | **Not measured.** Performance was measured for single-user bulk operations (see test report); no multi-user load test was run. Do not claim a concurrent-user number. |
| 12 | Responsive check | **Static + served-page check only** (viewport meta, responsive grid, no horizontal-overflow audit in a real browser). A live browser pass at desktop/tablet/mobile widths is still to be done — see the test report for the exact method and the remaining step. |
| 13 | Email delivery | **Log mailer by default.** No SMTP provider is configured; set `MAIL_*` before go-live or no email is delivered. |
| 14 | `bands_text` field (grading-scale form) | **Fixed in Phase 7** — removed; it was a dead field (the controller only reads the `bands` rows). |
| 15 | `AccountingService::nextEntryNo` concurrency edge | **Fixed in Phase 7** — counter-backed with row lock; the unique index on (school, entry_no) remains as backstop. |
| 16 | Phase 6 scheduler entries missing | **Fixed in Phase 7** — `messages:dispatch-scheduled` and `fees:send-reminders` existed as commands but were never scheduled; they are wired in `routes/console.php` now. The Render cron job itself still needs creating (see deployment guide). |
| 17 | `fees/payment-show` Blade 500 | **Fixed in Phase 7** — `@endif@endcan` adjacency left `@endcan` uncompiled (the same pattern Phase 5 fixed in 16 other views; this one was missed). The page rendered 500 for every payment view until this fix. |

## 9. Backup and recovery documentation

- `docs/BACKUP_RECOVERY.md` — schedule, how backups work (SQLite
  copy + integrity check; mysqldump for MySQL/TiDB), verification,
  retention (30 days), file-storage notes, restore procedures for
  SQLite and MySQL/TiDB, disaster-recovery table.
- Commands: `backup:database` (daily 02:00) and `backup:verify
  --latest` (daily 02:30), both scheduled; tested end-to-end in
  `tests/Feature/Phase7Test.php` (good backup verifies, corrupt
  file fails, 40-day-old file pruned at 30-day retention).
- Verified locally 2026-11-30: 2,248,704-byte backup, integrity
  `ok`, 148 tables.

## Production-ready verdict

**NOT declared production-ready.** The code, tests and docs in this
repo are complete for the 7 phases and the suite is green — but the
following are true blockers/conditions for a real school going live,
and they are outside what this phase could verify from the dev VM:

1. **Live verification of the Phase 7 code outstanding** — the home
   page does load the sign-in page live (parent verified 07:06 IST,
   so the TiDB TLS fix works), but the Phase 7 code is not on `main`
   yet and no Phase 7 feature has been run against TiDB or on Render.
   Do not put a school on it until the Phase 7 deploy + `/up` + home
   page + login + one fee payment are verified live.
2. **Scheduler cron job not created** — backups, fee reminders and
   scheduled messages do not run until the Render cron job exists.
3. **No SMTP provider** — no email is delivered until `MAIL_*` is set.
4. **No payment provider** — no online payments until Razorpay is
   connected (manual recording works).
5. **File backup off-host not set up** — uploads live only on
   Render's ephemeral disk until copied elsewhere.
6. **No error tracker** — errors surface only in Render logs.

None of these is a code defect in the repo; all six are deployment
steps. Once 1–3 are done (plus 4/5 if the school needs them), the
system is ready for a pilot with one school and real users, with the
audit log and backups as the safety nets.

## Sign-off (Phase 7)

- All 7 phases complete; full suite green; smoke test green (see
  `docs/TEST_REPORT.md` for exact numbers).
- Commit: _see `docs/PHASES.md` for the Phase 7 SHA_.
- Nothing in this checklist is claimed that was not measured or
  verified — see the test report for the evidence.

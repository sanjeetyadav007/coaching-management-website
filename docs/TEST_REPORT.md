# SCHOOL OS — Test Report (Phase 7, final)

The full QA battery for the completed 7-phase build, run on
**2026-11-30** from the dev VM. Local database is **SQLite**;
TiDB/MySQL is configured only in `.env.example` and cannot be reached
from this VM (the sandbox blocks raw TCP) — **no live-database test is
claimed here**. Live Render/TiDB verification is a separate step.

## 1. Automated suite — the headline

| Command | Result |
|---|---|
| `php artisan test` (full suite) | **169 passed, 1,232 assertions, 0 failures** — 491.76s |
| `php artisan test --filter=Phase7Test` | **31 passed, 465 assertions** — 85.94s |
| Baseline before Phase 7 | 138 passed, 767 assertions — all still green |
| `php artisan migrate:fresh --seed` | Exit 0 (seeders complete, incl. Phase 6) |
| `php -l` on every touched PHP file | Clean |
| `php artisan view:cache` | "Blade templates cached successfully." |

Breakdown: 138 baseline (Phases 1–6) + 31 new Phase 7 tests =
169. The Phase 2 MFA test was updated intentionally (confirm now
redirects to the recovery-codes page, which is the new behaviour) —
that is not a regression.

## 2. Functional coverage

Every module has tests from its own phase; Phase 7 added coverage
where Phases 4–6 were thin:

- **MFA recovery codes** — codes generated at setup and shown once;
  a code authenticates exactly once (second use fails); regeneration
  invalidates all previous codes; the codes page redirects unless
  the codes were just generated; disabling MFA deletes the codes.
- **Encrypted TOTP secret** — the stored value is not the plaintext
  secret; the migration encrypts legacy plaintext values in place.
- **Audit-log immutability** — an update attempt and a delete attempt
  on an `AuditLog` (and an `IntegrationLog`) both fail at the model
  level; there are no update/delete routes.
- **Audit calls** — role-permission change, user role change,
  attendance correction request + approval, marks change (old/new
  values asserted), manual journal entry, concession request.
- **Backup** — `backup:database` end to end (SQLite copy +
  integrity check); `backup:verify --latest` passes on the good
  file and fails on a corrupt file; retention pruning removes a
  40-day-old file at a 30-day window.
- **Integration status honesty** — with no credentials configured,
  every provider reads "Not connected" (QR is the only built-in
  "Connected"; the `array` mailer also reads "Not connected").
- **CSRF** — the only CSRF exemption in the app is the
  signature-verified Razorpay webhook (route configuration test).
- **Scheduler** — all four jobs are registered
  (`messages:dispatch-scheduled` every 5 min, `fees:send-reminders`
  daily 07:00, `backup:database` daily 02:00, `backup:verify
  --latest` daily 02:30).
- **No fake statistics** — the dashboard reads real queries; the
  "coming soon" placeholder pages are honest about their phase.
- **Regression guards** — journal entry numbers are sequential under
  the new counter; the grading-scale form has no dead `bands_text`
  field; a student update cannot change `school_id`; a parent cannot
  view another child's payment.

## 3. End-to-end chains (all four, tested in Phase 7)

| Chain | What the test does | Result |
|---|---|---|
| Student → class → attendance → parent notification | Student enrolled in a class; attendance marked absent; parent of that child receives the notification; parent of another child does not | ✅ Pass |
| Fee demand → payment → receipt → ledger → accounting | Demand generated → cash payment recorded → receipt issued → ledger shows demand + payment → accounting journal is balanced (debits = credits) | ✅ Pass |
| Exam → marks → result → report card → parent portal | Exam created → marks entered → result published → report card renders for the linked parent → 403 for the parent of another child | ✅ Pass |
| Employee → attendance → leave → payroll | Employee created → attendance marked → leave requested + approved (balance deducted) → payroll run processes the employee | ✅ Pass |

## 4. Security tests

| Area | Evidence | Result |
|---|---|---|
| Unauthorised role, every module | Role-less user gets **403 on all 35 module index pages** | ✅ Pass |
| Cross-school IDOR | 403/404 on 9 Phase 4–6 record URLs (fee payment, report card, payslip, certificate, transport route, hostel, inventory item, library book) | ✅ Pass |
| Parent scoping | Parent sees own child's payment (200) and gets 403 on another child's | ✅ Pass |
| Session manipulation | Session list/revoke tested in Phase 2; `must_change_password` forces a change on first login (verified in the smoke test) | ✅ Pass |
| File upload vulnerabilities | Phase 3: allowlisted types, private disk, authorised download. Re-grepped in Phase 7 — no new upload path added | ✅ Pass |
| Sensitive data exposure | Medical fields restricted (Phase 2); payroll detail hidden from the Accountant analytics view (Phase 6); cross-school queries scoped by `ensureSchoolScope()` on every show action | ✅ Pass |
| XSS / Blade escaping | Re-grepped `{!!!!}` in Phase 7: only 3 occurrences, all safe (internal component `$inner`; `nl2br(e(...))` on a certificate). No new unescaped output added | ✅ Pass |
| SQL injection | Parameterised queries only (Eloquent / query builder). No raw SQL with interpolation found; the TOTP migration uses bound parameters | ✅ Pass |
| CSRF (live) | `POST /login` and `POST /logout` without a token → **419** (smoke test, live server) | ✅ Pass |
| Webhook signature | `POST /razorpay/webhook` without a signature → **400** (smoke test, live server) | ✅ Pass |
| Rate limiting | Login `throttle:10,1`; forgot/reset `throttle:5,1`; MFA challenge `throttle:10,1` — unchanged from Phase 2/3, re-verified in config | ✅ Pass |
| Secrets management | `.env.example` placeholders only; seeders throw without `SEED_*` passwords; `git status` clean of `.env`; no provider key stored in the DB (pasted keys only flip a "configured" flag) | ✅ Pass |

## 5. Performance (measured, not claimed)

Seeded datasets, SQLite, this dev VM (1.5 shared CPUs). Timings are
from the Phase 7 suite run, printed by the tests as `[PERF]` lines:

| Operation | Measured | Threshold asserted |
|---|---|---|
| 500-student list page | **0.54s** (second run 0.22s) | < 30s |
| Bulk attendance for 50 students | **0.28s** (second run 0.21s) | < 30s |
| Monthly fee generation for 500 students | **1.9s** (second run 1.23s) | < 60s |
| Student-directory CSV export (500+ students) | **0.16s** | < 30s |

Notes: the two runs differ because the second run benefits from a
warm SQLite page cache — the slower (first-run) numbers are reported
as the measured figure. No concurrent-user load test was run; no
concurrent-user number is claimed.

## 6. Responsive — how it was checked

**No live browser render was performed in this phase** (this VM has
no Chromium/Playwright and the subagent has no live browser). A live
browser pass at desktop/tablet/mobile widths is still to be done —
see `docs/DELIVERY_CHECKLIST.md` item 12.

What *was* checked (static + served-page audit, 2026-11-30):

- `<meta name="viewport" content="width=device-width,
  initial-scale=1">` present in both `layouts/app.blade.php` and
  `layouts/guest.blade.php`.
- No fixed pixel widths in the app CSS that would force horizontal
  scroll: the only fixed widths are the sidebar (264px / 72px
  collapsed) and a `max-width: 1440px` content container with
  `width: 100%`.
- Bootstrap responsive grid used throughout: 767 `col-12` / `col-md-*`
  / `col-lg-*` class usages across the views.
- Tables scroll horizontally instead of breaking the layout:
  `.sos-table-wrap { overflow-x: auto; }` (design system) and
  `table-responsive` wrappers on data tables; tabs also scroll
  (`overflow-x: auto`).
- A `@media (max-width: 991.98px)` breakpoint in `app.css` handles
  the sidebar/navigation below tablet width.
- All 128 admin pages returned 200 when served (see §7) — no layout
  crash at the HTML level.

## 7. Smoke test — served pages, live server (2026-11-30)

`php artisan serve` on port 8007, curl crawl of **every sidebar menu
route** (from `config/schoolos.menu`) plus the Phase 7 pages
(integrations hub, MFA/security pages, providers, grading scales,
corrections, trial balance, payroll report, certificate templates,
search). Temp passwords were set by a fixture script, then
`must_change_password` was restored on all three accounts and the
server stopped. Script: `/tmp/smoke7.sh` (kept on the VM, not in the
repo).

| Role | URLs | 200 | 403 | 404 | 500 | 419 |
|---|---|---|---|---|---|---|
| Admin (`admin@schoolos.local`) | 128 | 128 | 0 | 0 | 0 | 0 |
| Parent (`parent@schoolos.local`) | 128 | 74 | 54 | 0 | 0 | 0 |
| Teacher (`teacher@schoolos.local`) | 128 | 57 | 71 | 0 | 0 | 0 |

- **Zero 500s and zero 404s across all 384 requests.** The 403s for
  parent/teacher are the correct behaviour (role-gated pages).
- Live CSRF: `POST /login` without a token → **419**;
  `POST /logout` without a token → **419**.
- Live webhook: `POST /razorpay/webhook` without a signature →
  **400** (signature-verified).
- Unauthenticated `GET /students` → **302** (to login).
- Public `GET /certificates/verify` → **200**.
- First run of the script had a bug (double slash `//students` → 404
  on every menu URL); fixed and re-run — the numbers above are from
  the corrected second run. The 200s in the first run (25 admin /
  15 parent / 12 teacher) were the extra URLs that had no leading
  slash; they are included in the second run's totals.

## 8. What was NOT tested

- **Live TiDB / MySQL** — no live-database test (see the header).
  The app is tested on SQLite locally.
- **Live Render deploy** — Dockerfile/entrypoint/`render.yaml` were
  verified from the repo only; the live home page, `/up` and login
  are a separate step for the deployer.
- **Concurrent users** — no load test.
- **Real browser rendering** — see §6.
- **Real provider calls** — Razorpay, SMS, WhatsApp, GPS, biometric
  and face-recognition providers are all "Not connected"; no live
  call to any provider was made (by design — no credentials exist).
- **A real payment** — no live gateway transaction was attempted.

## 9. Bugs found by this battery (all fixed)

1. `fees/payment-show` rendered a 500 for *every* payment —
   `@endif@endcan` left `@endcan` uncompiled (the pattern Phase 5
   fixed in 16 other views; this one was missed). Fixed with a
   space; grep confirmed it was the only remaining occurrence.
2. Integrations hub passed an `errors` array that collided with
   Laravel's shared `$errors` ViewErrorBag → 500. Renamed to
   `integrationErrors`.
3. Email status treated the `array` mailer as connected — now `log`
   and `array` both read "Not connected".
4. `AccountingService::nextEntryNo` counter seeded with the count
   instead of the number issued → re-issued JE-000001 under the
   unique constraint. Fixed (`last_no = seed + 1`).
5. Phase 6's `messages:dispatch-scheduled` and `fees:send-reminders`
   commands existed but were never scheduled — wired in
   `routes/console.php` (the Render cron job itself still needs
   creating).

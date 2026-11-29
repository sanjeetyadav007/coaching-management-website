# SCHOOL OS — Phase Tracker

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation, brand identity & design system | ✅ Complete — 2026-11-30, commit `3d9d76e5509b45ed0c538f9b15141dc74617d737` |
| 2 | Authentication, users, roles & core school management | ✅ Complete — 2026-11-30, commit `2eb432b0b3b7e22a052a756850bc70a0649667d8` |
| 3 | Academics, timetable & attendance engine | Planned |
| 4 | Complete fees management & finance ERP | Planned |
| 5 | Examinations, HR, payroll & school operations | Planned |
| 6 | Communication, reporting, analytics & automation | Planned |
| 7 | Security, integrations, QA & production launch | Planned |

## Phase 2 — what landed (2026-11-30)

- Spatie Laravel Permission 8.5.1 on the existing UUID roles/permissions tables
  (18 roles, 189 permissions); server-side enforcement on every route.
- Full auth: login lockout, forgot/reset password (log mailer locally), password
  change, session management, login history, account activation, TOTP MFA.
- Students SIS (11-tab profile, duplicate detection, Excel import/export,
  QR ID card), Admission CRM (approve → enrol creates the student),
  Parents (server-side child scoping), Teachers/Employees, Classes/Sections/
  Subjects/Sessions.
- Tests: 35 passed (181 assertions) — 12 Phase 1 + 21 Phase 2 + 2 example.
  Local testing on SQLite only; TiDB is unreachable from this VM (sandbox
  blocks raw TCP) and remains UNVERIFIED — live-DB check needs Render.
- Commit SHA: `2eb432b0b3b7e22a052a756850bc70a0649667d8` (220 files, 966 KiB).
- TLS fix shipped first as its own commit `9eeced424fdcd4d759e8c838fcc9cdb0e5f9cc25`
  (TiDB "insecure transport" — MySQL SSL CA defaults to the system bundle;
  Dockerfile installs ca-certificates; entrypoint retries 10x15s with logging).
  Live verification of the TLS fix is pending the parent's check of the home
  page after the Render redeploy.

# SCHOOL OS — Phase Tracker

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation, brand identity & design system | ✅ Complete — 2026-11-30, commit `3d9d76e5509b45ed0c538f9b15141dc74617d737` |
| 2 | Authentication, users, roles & core school management | ✅ Complete — 2026-11-30, commit `2eb432b0b3b7e22a052a756850bc70a0649667d8` |
| 3 | Academics, timetable & attendance engine | ✅ Complete — 2026-11-30, commit `4072d18b758e69719d4d98d10c6944f305a2a833` |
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

## Phase 3 — what landed (2026-11-30)

- Session engine + rollover: multiple sessions, activation (exactly one
  current), closure, and a rollover workflow that writes a
  `student_academic_history` row *before* moving each student — promotion
  never overwrites historical records. Audit trail via promotion runs.
- Academics: subject groups, syllabus chapters, learning objectives, lesson
  plans, class diaries, academic calendar (holidays + school events),
  academic progress tracking.
- Timetable: period/classroom configuration, class + teacher timetables,
  conflict detection blocking double-booked teachers and rooms (validation
  + tests), substitute teachers, publishing, printable timetables.
- Attendance: extends the Phase 1 `attendance_records` table (no duplicate
  table) — manual marking, QR / ID-card check-in, corrections with approval,
  locking, late/early tracking, percentage maths, low-attendance alerts,
  analytics, CSV export. Face/biometric is **integration-ready only**
  (consent records + settings, labelled "Not connected").
- Homework: creation, due dates, attachments (allowlisted types, private
  storage), submissions, grading, pending lists, parent visibility limited
  to their linked children.
- Discipline & wellbeing: behaviour records, incidents, actions, counselling,
  follow-ups, parent communication, restricted notes (senior staff only).
- Phase 2 gap fixed: `students.user_id` links a student record to its login
  account; a signed-in Student sees only their own record (demo:
  `student@schoolos.local` → Aarav Sharma).
- Security pass (folded into Phase 3, see `tests/Feature/SecurityTest.php`):
  no default seed passwords (seeders throw without `SEED_ADMIN_PASSWORD` /
  `SEED_DEMO_PASSWORD`), forced password change on first login, server-side
  school scoping on every controller, no privilege escalation via role
  assignment, security headers, secure session cookies in production,
  allowlisted uploads on private storage with authorised downloads.
- Tests: 66 passed (350 assertions) — 39 baseline + 11 Phase 3 + 16 security.
  Local testing on SQLite only; TiDB remains UNVERIFIED from this VM.
- Commit SHA: `4072d18b758e69719d4d98d10c6944f305a2a833`.

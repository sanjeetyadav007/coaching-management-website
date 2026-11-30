# SCHOOL OS — Administrator Guide

For the school administrator (School Admin / Super Admin). This guide
covers setup and day-to-day administration of the modules as built.
Day-to-day use by teachers, accountants and parents is in
`docs/USER_MANUAL.md`.

## 1. First login

1. Sign in as `admin@schoolos.local` with the `SEED_ADMIN_PASSWORD`
   set in the Render dashboard. You are forced to change the password
   on first login — pick a strong one; it is never the seed password
   again.
2. Go to **Security → Two-Factor Auth** and enable TOTP (Google
   Authenticator / Authy). Save the **recovery codes** shown once on
   setup — each signs you in once if you lose your phone. Regenerate
   them from the same page if they are lost (old codes stop working).
3. Check **Settings** (school name, logo, session, working days,
   class levels) and **Integrations** — everything reads
   "Not connected" until real provider credentials exist, which is
   correct (see `docs/INTEGRATIONS.md`).

## 2. School setup order

Do these in order; later steps depend on earlier ones.

1. **Settings** — school profile, logo, academic session
   (2026-2027), class levels, working days.
2. **Users & Roles → All Users** — create staff accounts. Assign
   roles; never give a role above the person's job. Role levels
   cap what an admin can grant (you cannot grant a role above your
   own level, and system roles are Super Admin only).
3. **Academics → Academic Sessions** — exactly one session is
   current. **Classes & Sections**, **Subjects** — then
   **Teachers** (assign class teachers / subject teachers).
4. **Timetable → Periods, Classrooms** — then class timetables
   (conflicts are blocked: no double-booked teacher or room).
5. **Fees & Finance → Fee Heads, Fee Structures** — 13 configurable
   heads, plans (monthly / quarterly / half-yearly / annual /
   one-time / instalments), late-fee rules. Then **Accounting** —
   the default chart of accounts is seeded; check it before the
   first payment is recorded.
6. **Examinations → Categories, Grading Scales** — the default
   CBSE-style scale (A1–E) is seeded; edit bands if the school
   differs.
7. **HR → Designations, Leave Types** (CL/SL/EL seeded with
   balances), **Payroll → Structures & Settings** (PF/ESI/PT/TDS
   rates from settings, never hardcoded).
8. **Communication → Templates, Providers** — message templates and
   notification rules are seeded; providers stay "Not connected"
   until credentials exist.

## 3. Roles & permissions (18 roles, 297 permissions)

The full matrix is `docs/ROLE_PERMISSION_MATRIX.md` — generated from
the live data (`php artisan schoolos:permission-matrix`), never
hand-typed. Headlines:

| Role | Sees / does |
|---|---|
| Super Admin (100) | Everything (297 permissions). Only this role edits system roles. |
| School Admin (90) | Almost everything (295). Day-to-day administration. |
| Principal (80) / Vice Principal (70) | Broad view + approvals, no system settings. |
| Accountant (50) | Fees, payments, accounting, payroll view/export. |
| Fees Manager (50) | Fee structures, demands, concessions. |
| Admission Officer (50) | Admissions CRM. |
| Academic Coordinator (60) | Academics, timetable, exams, certificates. |
| Teacher (40) / Class Teacher (45) | Own classes: attendance, marks entry, homework, timetable. Teachers **cannot publish** results. |
| HR Manager (50) | HR + payroll. |
| Librarian / Transport Manager / Hostel Warden (30) | Their module only. |
| Auditor (20) | Read-only across modules (66 view/export permissions). |
| Parent/Guardian (10) / Student (10) | Only their own / linked children's records. |

Rules that are enforced server-side (not just hidden in the menu):
- A user can only grant roles/permissions they hold themselves.
- A role's level cannot exceed the granting admin's level.
- Cross-school access is blocked (403) — a user scoped to one
  school cannot open another school's records, even with a direct URL.
- Parents see only linked children; students see only themselves.

## 4. Admissions → enrolment

**Students → Admissions**: an enquiry becomes an application, then
approve → enrol creates the student record (class, section, admission
number, session). Duplicate detection warns on matching name + phone /
DOB. A student login account can be linked (`students.user_id`) so the
student sees only their own record.

## 5. Attendance

- **Mark Attendance**: pick a section + date, mark present/absent/
  late. Absent students notify their parents automatically (in-app +
  email; SMS/WhatsApp only when connected).
- **Corrections**: a wrong mark is never edited in place — request a
  correction, which needs approval before it applies. Both the
  request and the approval are audit-logged with old/new values.
- **Locks**: lock a date range so no further marking happens.
- **QR Check-in**: students check in with their ID-card QR.
- **Biometric / face**: consent records only — no device is
  connected (see `docs/INTEGRATIONS.md`).
- **Staff Attendance** (HR): daily staff marking; feeds leave and
  payroll indirectly through leave balances.

## 6. Fees & finance — the money rules

These are load-bearing; get them wrong and the accounts will not
balance.

- **All money is integer paise** — no floats anywhere. A demand of
  ₹2,500 is `250000` paise in the database.
- **Demands are never income.** Only cash actually received is posted
  to accounting. A demand creates a receivable, not revenue.
- **Duplicate-proof:** a demand is unique per (school, student, fee
  head, billing period, instalment). Running monthly generation twice
  creates nothing the second time.
- **Payments:** cash, UPI, bank transfer, cheque, online gateway.
  Full / partial / advance. Cheque payments stay `pending` until
  verified; cash/UPI verify immediately. **Idempotent:** re-submitting
  the same payment (same idempotency key) returns the original —
  double-clicking cannot double-charge.
- **Receipts:** every payment gets a receipt number; a cancelled
  payment keeps its number as VOIDED — numbers are never reused.
- **Concessions & refunds:** both need approval by someone other
  than the requester. Both are audit-logged.
- **Late fees:** flat / per-day / percentage, with grace periods,
  applied by the generation run.
- **Ledger:** every student's ledger (demands, payments, concessions,
  adjustments, refunds, late fees) is derived from real records —
  reports and ledger agree by construction.
- **Accounting:** balanced double-entry journals (debits = credits,
  enforced). Trial balance must balance. Journal entry numbers are
  sequential per school (counter-backed, concurrency-safe).
- **Manual journals** (Accounting → Journals → New) are financial
  adjustments and are audit-logged with their lines.
- **Razorpay:** online payments only when connected; otherwise the
  parent portal says "Not connected" and cashier-recorded payments
  are the path.

## 7. Exams & results

- Create the exam, add subjects (max/passing marks), enter marks.
  Marks above max are rejected; a published exam blocks direct
  entry — changes after publish go through the **correction
  workflow** (request → approve/reject, audit-logged with old/new).
- **Publish** computes results, ranks (ties share a rank) and
  notifies parents. Report cards (HTML + PDF) are per student; a
  parent opening another child's report card gets 403.
- **Grading scales:** bands are stored per school; the form takes
  min% / max% / grade / grade point rows (the old free-text
  `bands_text` field was removed in Phase 7 — it did nothing).

## 8. HR & payroll

- **Leave:** request → approve deducts the balance; requesting
  beyond the balance is rejected. Balances are per employee, type
  and year.
- **Payroll:** a run is per school + month (unique). Processing
  computes every employee's item from their salary structure
  (basic + allowances − PF/ESI/PT/TDS = net, with a traceable
  breakdown). **Known behaviour:** an employee with no personal
  structure is paid from the school-wide default structure — assign
  an explicit structure to override it (see the delivery checklist).
  The processor cannot approve their own run; approval needs a
  different approver.
- **Contracts, appraisals, exits** live under HR; job postings and
  interviews under HR → Jobs.

## 9. Operations: transport, library, hostel, inventory, certificates

- **Transport:** vehicles (capacity enforced), drivers, routes +
  stops, allocations, attendance. GPS is "Not connected" until a
  provider exists. Transport-fee demands are raised automatically
  once per student/session/period.
- **Library:** books, members, issue/return (overdue fine posts as a
  fee demand + ledger entry — one ledger, no double count), reservations.
- **Hostel:** hostels → rooms → beds (capacity enforced, no
  over-allocation), allocations, attendance, visitors, maintenance.
  **Hostel fees are manual demands only** — allocating a bed does
  not auto-raise a fee demand (unlike transport). Raise the demand
  by hand.
- **Inventory:** categories, items, vendors, purchase requests /
  orders, goods-received notes, stock adjustments/issues, assets.
  Low-stock alerts come from the reorder level.
- **Certificates:** templates with `{student_name}`-style
  placeholders, unique numbers (locked counter), public verification
  at `/certificates/verify` (no login needed), revoke.

## 10. Communication, reports, automation

- **Communication centre:** compose by audience (everyone / class /
  parents of class / individual), templates, scheduled sending.
  Delivery is logged per recipient; failed channels say why.
- **Notification rules:** 8 default rules (absent, fee due/overdue,
  payment received, result published, homework, leave approved…).
  Per-user channel preferences decide which channels actually deliver.
- **Automation:** 5 default rules (e.g. low attendance, student
  passed → promotion eligible). Runs are recorded with success /
  failure; a failed run can be retried.
- **Reports:** 40 reports in 6 categories; CSV / XLSX / PDF export.
  Financial reports reuse the fee/report engine, so they agree with
  the ledger.
- **Analytics:** role-scoped — a teacher sees only assigned classes,
  a parent only linked children, an accountant sees no payroll detail.
- **Calendar:** month grid of school events, exams and holidays.

## 11. Audit log & security hygiene

- **Audit log:** every sensitive action is logged (user, action,
  module, record, old/new values, IP, timestamp): payments,
  concessions, refunds, attendance corrections, marks changes,
  student transfers, role/permission changes, manual journals,
  expense approvals, logins, MFA recovery-code use. Audit logs are
  **append-only** — there are no update/delete routes, and the model
  refuses update/delete attempts.
- **Sessions:** users can see their own sessions and revoke them
  (Security → My Sessions); login history is per user.
- **Password policy:** minimum 8 characters, mixed case + numbers.
  Seeded accounts must change password on first login.
- **Uploads:** only allowlisted types, private storage, authorised
  downloads. Never accept an executable upload.
- **Secrets:** nothing secret lives in the repo or the database.
  Rotate a leaked provider key in the provider's dashboard and in
  the Render env vars — never paste it into a chat, a ticket, or a
  settings form expecting it to be stored (it is not stored).

## 12. Backups & recovery

Daily database backup at 02:00, verified at 02:30 (see
`docs/BACKUP_RECOVERY.md`). **Your job:** confirm the scheduler cron
job exists on Render and that backup files appear in
`storage/app/backups/`; check the 02:30 verification line in the log
weekly. Copy backups off the host — a backup that only exists on the
machine it backs up is not a backup. Uploads on the local disk are
not covered by the database backup; copy `storage/app/private`
separately.

## 13. Session rollover (year end)

**Academics → Session Rollover**: creates the next session, then
promotes each student, writing a `student_academic_history` row
**before** moving them — promotion never overwrites history. Run it
once, review the promotion run record, and check the audit trail if
a student's class looks wrong afterwards.

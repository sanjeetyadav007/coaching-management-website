# SCHOOL OS — Phase Tracker

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation, brand identity & design system | ✅ Complete — 2026-11-30, commit `3d9d76e5509b45ed0c538f9b15141dc74617d737` |
| 2 | Authentication, users, roles & core school management | ✅ Complete — 2026-11-30, commit `2eb432b0b3b7e22a052a756850bc70a0649667d8` |
| 3 | Academics, timetable & attendance engine | ✅ Complete — 2026-11-30, commit `4072d18b758e69719d4d98d10c6944f305a2a833` |
| 4 | Complete fees management & finance ERP | ✅ Complete — 2026-11-30, commit `d9b83352f6a81c0a5a8214a9b761a7365417e5cc` |
| 5 | Examinations, HR, payroll & school operations | ✅ Complete — 2026-11-30, commit `face66015344d9dd1c4b8d3fdfe4aaa36497024d` |
| 6 | Communication, reporting, analytics & automation | ✅ Complete — 2026-11-30, commit `9445d11551dea91e7b5b0745777ac0f92333928f` |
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

## Phase 4 — what landed (2026-11-30)

- Fee structure: 13 configurable fee heads with class/section/student/
  session scoping and monthly / quarterly / half-yearly / annual / one-time /
  custom-installment plans. All money is integer paise (`App\Support\Money`).
- Demand engine: plan-aware monthly generation, specificity student > section
  > class > school, approved concessions applied at generation, late-fee
  rules (flat / per-day / percentage) with grace periods. Duplicate-proof by
  a unique DB constraint (school, student, fee head, billing period,
  installment) — a second run is a no-op, proven by test.
- Payments: cash, UPI, bank transfer, cheque, online gateway, other; full /
  partial / advance; multi-head allocations in one transaction; cheque
  verification; cancellation keeps the receipt VOIDED (number never reused);
  refunds with approver != requester and audit trail; receipt PDF + print.
  Transaction-safe and idempotent (double-submit, same key = one payment).
- Concessions & scholarships: percentage / fixed / sibling / staff /
  scholarship / assistance, approval by someone other than the requester.
- Student fee ledger: demands, payments, concessions, adjustments, refunds,
  late fees, outstanding and closing balances from real records; seeded demo
  demands/payments write ledger entries so reports and ledger agree (tested).
- Parent fee portal: linked children only (server-side), demands, outstanding,
  payment history, concessions, receipt downloads, in-app reminders; Razorpay
  checkout when connected, clear "Not connected" state otherwise.
- Reports: collection, outstanding, defaulter, fee-head, class, concession,
  refund, late-fee, advance — session/month/class/section/date filters,
  pagination, CSV / Excel / PDF export.
- Accounting: default chart of accounts, balanced double-entry journals and
  vouchers, general ledger, trial balance (must balance — tested), profit &
  loss, balance sheet, cash flow, bank reconciliation. Demands are never
  income — only cash received is posted.
- Expenses: categories mapped to expense accounts, vendor bills, approval
  (not by the requester), payment posts a balanced journal entry; attachments
  allowlisted on private storage with authorised download.
- Razorpay: SDK installed; order creation, server-side signature verification,
  signature-verified idempotent webhooks, failed-payment handling, refunds,
  reconciliation. Integration-ready, "Not connected" without env credentials;
  no card details stored anywhere.
- RBAC: new `accounting` module (9 permissions, 234 total); Accountant and
  Fees Manager hold all `accounting.*`; policies on FeeDemand, FeePayment,
  FeeConcession, Account and Expense.
- Tests: 86 passed (451 assertions) — 66 baseline + 20 Phase 4.
  Local testing on SQLite only; TiDB remains UNVERIFIED from this VM.
- Commit SHA: `d9b83352f6a81c0a5a8214a9b761a7365417e5cc`.

## Phase 5 — what landed (2026-11-30)

- Examinations: exam categories (unit/monthly/half-yearly/annual/practical,
  seeded), exams per class/section/session, subjects with max + passing
  marks, exam dates/times, exam-room allocation with double-booking guard,
  invigilator allocation, marks entry (range-checked), marks verification.
- Result engine: subject totals, aggregate, percentage, grade + GPA from the
  school's configurable grade scale (DB bands, config fallback — boundaries
  never hardcoded in controllers), competition ranks (ties share a rank),
  pass/fail (subject passing marks + overall pass %), attendance summary.
  Publish computes everything, notifies parents, and locks marks: a
  published result changes ONLY through the correction workflow (request →
  approve/reject, marks updated, result + ranks recomputed, AuditLog entry).
- Report cards: on-screen + Dompdf PDF with school branding, student
  details, class/section, subject-wise max/obtained/grade, total, percentage,
  result, attendance, teacher + principal remarks, signature areas.
- HR: designations, recruitment (job postings, applications, interview
  tracking with rating/feedback), employee contracts + documents, staff
  attendance, leave types/balances/requests (approval deducts the balance;
  insufficient balance is rejected), appraisals, resignation/exit with
  clearance (completion deactivates the employee).
- Payroll: salary structures with fixed / % -of-basic allowance and
  deduction components, monthly runs (process → approve → paid; processor
  cannot approve their own run), traceable payslips (every component and
  statutory line shown with inputs), PDF payslips, monthly reports, salary
  history. Statutory rates (PF, ESI + threshold, professional tax, standard
  deduction, TDS slabs) live in settings, editable by an admin — never
  hardcoded. All money in integer paise.
- Transport: vehicles (registration, capacity, insurance/fitness expiry),
  drivers + licences, routes + stops, student allocation with vehicle
  capacity enforced (raises a Phase 4 transport-fee demand when the route
  has a fee), maintenance / fuel / insurance records, transport attendance,
  GPS tracking page labelled "Not connected" (provider settings only, no
  fake live tracking).
- Library: catalogue (ISBN, author, publisher, categories), inventory,
  members, issue/return/renewal (max 2 renewals), reservations, overdue
  tracking; overdue fines post into the student's Phase 4 fee ledger as a
  Library Fine demand + ledger entry (no second ledger).
- Hostel: hostels, rooms, beds (auto-created from room capacity), allocation
  with bed-vacancy AND room-capacity enforcement (never over-allocates —
  tested), hostel attendance, warden assignment, visitor records,
  maintenance requests.
- Inventory & procurement: categories, items + stock + reorder levels,
  vendors, purchase requests (approve/reject), purchase orders (receive
  goods → stock increases), stock adjustments (cannot go below zero),
  issue/return, asset register + allocation + maintenance, low-stock alerts.
- Certificates: bonafide, transfer, leaving, character, study, fee,
  admission, custom — configurable templates with placeholders, unique
  certificate numbers (never reused, locked counter), verification codes,
  public verification lookup (no login), PDF generation, revocation (fails
  verification afterwards).
- Phase 4 gap closed: `FeePaymentService::applyAdvance` now has a route
  (`POST /fees/payments/{payment}/apply-advance`) + button on the payment
  page; tested end to end.
- RBAC: new `hr`, `payroll`, `certificates` modules (27 permissions each, 261
  total); HR Manager holds all hr.* + payroll.*; Librarian all library.*;
  Transport Manager all transport.*; Hostel Warden all hostel.*; Principal /
  Vice Principal view/manage/approve on the new modules; policies on
  ExamResult, Certificate, PayrollItem and Exam (publish/correct).
- Bugs found + fixed in testing: (1) Blade directives immediately preceded
  by a word character are left uncompiled — 16 `@endif@endcan` /
  `@endforeach@endcan` spots fixed with a space separator. (2) Blade
  `@foreach` cannot parse nested parentheses — 3 views fixed by sorting in
  the controller. (3) `ResultService::enterMarks` used a possibly stale
  cached `exam` relation, which could bypass the publish guard — now
  refreshes the subject first. (4) `ResultService::requestCorrection`
  queried `exam_marks.subject_id`, a column that does not exist — now
  resolves the ExamSubject first.
- Tests: 112 passed (580 assertions) — 86 baseline + 26 Phase 5.
  Local testing on SQLite only; TiDB remains UNVERIFIED from this VM.
- Commit SHA: `face66015344d9dd1c4b8d3fdfe4aaa36497024d`.

## Phase 6 — what landed (2026-11-30)

- Communication centre (`Message`, `MessageTemplate`, `MessageRecipient`,
  `SendMessageJob` on the database queue): announcements, circulars,
  class-wise notices, individual + bulk messages, scheduled messages,
  templates with `{placeholders}`, per-message delivery status, history.
  In-app extends the existing notification centre; email via Laravel mail
  (log driver locally). SMS / WhatsApp / push are integration-ready only:
  provider settings page with connection status + error log, labelled "Not
  connected"; a pasted key only flips `comm.{channel}.configured` and is
  never stored.
- Notification rules engine (`NotificationRule`, `NotificationRuleEngine`,
  `NotificationService` as the single delivery point): 8 wired events —
  student absent, fee due, fee overdue, payment successful, result
  published, homework assigned, leave approved, admission approved — each
  hooked into the real controller/service that raises it. Per-user
  preferences (channel + per-event toggles) and a `DeliveryLog` row for
  every attempted delivery.
- Role analytics (`DashboardService::roleAnalytics`, extended not
  replaced): Super Admin, Principal, Accountant, Teacher (assigned classes
  only), Parent (linked children only), Student (own record) — every number
  from a real query; the accountant view has no payroll detail.
- Reporting centre (`ReportingService`, 40 reports, 6 categories): date
  range, session, campus, class/section + module filters, sorting,
  pagination, CSV/Excel/PDF export, printing. Financial reports reuse the
  Phase 4 `ReportService`. Category-gated access — a parent cannot open HR
  payroll (403).
- Workflow automation (`AutomationRule`, `AutomationRun`,
  `AutomationService`): triggers, conditions, actions, execution history,
  failure logs, retry (`next_retry_at`, rehydrates stored context).
  Seeded defaults: attendance < 75% → notify class teacher + parent; fee
  overdue → reminder; admission approved → create enrolment (wires the
  existing enrol); leave approved → update leave balance (wires
  `LeaveService`); student passes → promotion-eligible. `fees:send-reminders`
  runs the fee rules daily.
- Global search extended (`SearchController`): students, parents, teachers,
  employees, receipts, admissions, classes, documents, payments,
  transactions — permission-gated and school-scoped.
- Calendar (`CalendarController`): month grid from real `SchoolEvent`,
  `Exam` and `Holiday` records, plus an upcoming-events list.
- RBAC: new `communication`, `automation`, `analytics`, `calendar` modules
  (9 actions each — 297 permissions total); Principal/VP hold all four,
  Accountant/Fees Manager/Teacher/Receptionist/HR Manager/Student/Parent
  hold the view-level subset their role needs. `permission:` middleware +
  policies on every new route.
- Bugs found + fixed in testing: (1) `users` has no `is_active` column
  (status enum) — `Message::resolveRecipients` and the message form queried
  it. (2) `CommunicationController::store` read `$v['subject']` when a
  template fills it — undefined key. (3) Carbon 3 `diffInDays` is signed,
  so `today()->diffInDays(past due date)` was negative and the fee command
  fired `fee.due` instead of `fee.overdue` — fixed in the command and in
  `AutomationService::scanFeeOverdue`. (4) `conditionsMet` looked up
  `min_X` literally instead of the `X` metric in the context, so the
  student-passed promotion rule never fired — fixed in both rule models.
  (5) Eloquent's `date` cast stores `Y-m-d H:i:s` in SQLite, so
  `whereBetween` on date strings excluded the month-end day — calendar
  queries switched to `whereDate` bounds. (6) `route()`'s third argument is
  `$absolute`, not query params — the export test passed `format` there and
  the HTML page (not the export) was asserted.
- Tests: 138 passed (767 assertions) — 112 baseline + 26 Phase 6.
  Local testing on SQLite only; TiDB remains UNVERIFIED from this VM.
- Commit SHA: `9445d11551dea91e7b5b0745777ac0f92333928f`.

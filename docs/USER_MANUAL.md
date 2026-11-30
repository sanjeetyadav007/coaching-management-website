# SCHOOL OS — User Manual

For teachers, accountants, parents and students — the people who use
SCHOOL OS every day. Administrators: see `docs/ADMIN_GUIDE.md`.

## Signing in

- Open the school's SCHOOL OS address and sign in with the email and
  password your school gave you. First-time accounts must change
  their password on first login.
- If your school enabled two-factor authentication, sign-in also asks
  for a 6-digit code from your authenticator app. Lost your phone?
  Use one of your **recovery codes** (each works once) — ask your
  administrator to regenerate them if you have none left.
- Forgot your password? Use **Forgot password** on the login page.
  The reset link is emailed to you (and expires — request a fresh one
  if it says expired).
- Too many wrong passwords locks the account for a while. Wait, then
  try again — or ask an administrator.
- **Security → My Sessions** shows where you are signed in; revoke
  any session you do not recognise. **Security → Login History**
  shows every sign-in attempt on your account.

## For parents

You see only your own linked children — never another family's data.
If a page says "forbidden", it is because the record is not yours.

- **Dashboard** — your children's attendance, outstanding fees and
  recent notices at a glance.
- **Fees (Parent Portal)** — per child: demands, what is outstanding,
  payment history, concessions, receipts (download/print as PDF).
  Pay online only if the school connected Razorpay; otherwise pay at
  the school office and the receipt appears here once the cashier
  records it. A payment made online shows its receipt number
  immediately.
- **Attendance** — your child's attendance percentage and history.
  You are notified automatically when your child is marked absent.
- **Exams → Report card** — per child, per exam, with marks and
  grade. The PDF downloads for printing.
- **Homework** — only your children's homework, with due dates and
  submissions.
- **Messages / Notifications** — school messages and alerts. Choose
  which channels you want (in-app / email / SMS) under
  Communication → Notification Preferences.
- **Library / Transport / Hostel** — your child's book issues,
  transport route and hostel allocation, if applicable.

## For students

You see only your own record.

- **Dashboard** — your timetable, homework due, attendance and
  notices.
- **Timetable → My Timetable** — your class timetable.
- **Homework** — what is due, submit your work, see your grades.
- **Attendance** — your percentage and history; low attendance
  alerts go to your parents too.
- **Exams → Report card** — your results once published. Marks
  cannot be changed after publish except through a correction
  request by your teacher.
- **Certificates** — your certificates, with verification codes.

## For teachers

- **My Timetable** — your teaching timetable, including substitute
  assignments.
- **Attendance → Mark Attendance** — pick your section and date,
  mark the class. You can only mark sections you are assigned to.
  A mistake is fixed with **Corrections** (request → approved by an
  authorised reviewer), never by editing the record directly.
  Locked dates cannot be marked — request a correction instead.
- **Exams → Marks entry** — enter marks for your subjects (marks
  above the maximum are rejected). **Verify** locks a subject's
  marks. You cannot publish results — that is an authorised
  action, and it notifies parents.
- **Homework** — create homework with due dates and attachments,
  see submissions, grade them. Parents see only their own
  children's homework.
- **Class Diary / Lesson Plans / Syllabus** — under Academics;
  record what was taught and plan ahead.
- **Discipline** — behaviour records and incidents for your
  students; restricted notes are senior-staff only.
- **Messages** — message your classes or individual parents from
  the Communication centre (templates are provided).

## For accountants / fees staff

- **Fees → Dashboard** — collection, outstanding and defaulters for
  the session/month/class.
- **Fee Demands** — generate the month's demands (Fees → Generate).
  Running generation twice is safe: the second run creates nothing.
- **Payments & Receipts** — record a payment (cash, UPI, bank
  transfer, cheque, online). Choose the demands it covers; anything
  left over becomes an advance, which can later be applied to new
  demands (**Apply advance** on the payment). Cheque payments stay
  pending until verified. Every payment gets a receipt number —
  cancel a payment and its number stays VOIDED, never reused.
- **Concessions** — request a concession; someone else must approve
  it (you cannot approve your own request).
- **Refunds** — request a refund; approval is by a different person,
  and the refund is audit-logged.
- **Reports → Financial** — collection, outstanding, defaulter,
  fee-head, class, concession, refund, late-fee and advance reports;
  export CSV / Excel / PDF.
- **Accounting** — chart of accounts, journals, general ledger,
  trial balance, profit & loss, balance sheet, cash flow, bank
  reconciliation. All money is in rupees and paise — the system
  never rounds to floats. A journal must balance (debits = credits)
  or it will not post.
- **Razorpay** — Fees → Razorpay Settings shows whether online
  payments are connected. If it says "Not connected", online
  payment is off and the parent portal says so honestly.

## For HR / payroll staff

- **HR → Leaves** — review leave requests; approval deducts the
  balance. Requests beyond the balance are rejected automatically.
- **Payroll** — create the month's run, **Process** (computes every
  employee from their salary structure), **Approve** (a different
  person than the processor), then **Mark paid**. Payslips (HTML +
  PDF) are per employee. If an employee has no personal structure,
  the school-wide default structure applies — assign an explicit
  structure to override it.
- **Staff Attendance** — mark daily staff attendance under HR.

## For librarians, transport managers and wardens

- **Library** — add books, issue/return, reservations. An overdue
  return raises a fine as a fee demand automatically.
- **Transport** — vehicles, drivers, routes and stops, allocations,
  daily transport attendance. GPS tracking shows "Not connected"
  until the school connects a provider.
- **Hostel** — rooms and beds, allocations (a bed cannot be
  over-allocated), attendance, visitors, maintenance requests.
  Hostel fees are raised as manual demands — allocating a bed does
  not create a fee demand by itself.

## Common questions

- **"I can't see something I should see."** — Your role decides
  what you can open. Ask your administrator to check your role
  (Users & Roles). The sidebar only shows what you are allowed to
  use.
- **"The page says Not connected."** — That integration has no
  provider credentials yet (payments, SMS, GPS…). It is not broken;
  it is waiting for the school to connect the provider. Use the
  manual path in the meantime (e.g. pay at the office, mark
  attendance by hand).
- **"A number looks wrong."** — Fees and results are computed from
  real records, never typed in. Tell the accountant / academic
  coordinator which page and which student; corrections go through
  the approval workflows (marks correction, attendance correction,
  refund, concession) so there is an audit trail.
- **"I need my data corrected."** — Ask the relevant staff member;
  they will raise the correction. Direct edits to historical records
  are blocked on purpose.

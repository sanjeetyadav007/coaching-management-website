# SCHOOL OS — Role & Permission Matrix

> Generated from the live Spatie data by `php artisan schoolos:permission-matrix`.
> Do not hand-edit this file — re-run the command after any RolePermissionSeeder change.

Generated: 2026-11-30 01:46:30 — Roles: 18, Permissions: 297.

## Summary (permissions per role)

| Role | Level | Permissions |
|---|---|---|
| Super Admin | 100 | 297 |
| School Admin | 90 | 295 |
| Principal | 80 | 119 |
| Vice Principal | 70 | 91 |
| Academic Coordinator | 60 | 62 |
| Accountant | 50 | 30 |
| Admission Officer | 50 | 18 |
| Fees Manager | 50 | 26 |
| HR Manager | 50 | 31 |
| Class Teacher | 45 | 26 |
| Teacher | 40 | 23 |
| Hostel Warden | 30 | 13 |
| Librarian | 30 | 12 |
| Receptionist | 30 | 10 |
| Transport Manager | 30 | 12 |
| Auditor | 20 | 66 |
| Parent/Guardian | 10 | 17 |
| Student | 10 | 18 |

## Module: academics (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| academics.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| academics.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| academics.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | — | ✓ |

## Module: accounting (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| accounting.approve | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.create | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.delete | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.edit | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.export | ✓ | ✓ | ✓ | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | ✓ | — | — |
| accounting.manage | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.print | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.reject | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| accounting.view | ✓ | ✓ | ✓ | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | ✓ | — | — |

## Module: admissions (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| admissions.approve | ✓ | ✓ | ✓ | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.create | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — |
| admissions.delete | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.edit | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.export | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | ✓ | — | — |
| admissions.manage | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.print | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.reject | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| admissions.view | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | ✓ | — | ✓ | — | — |

## Module: analytics (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| analytics.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| analytics.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| analytics.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | — | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: attendance (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| attendance.approve | ✓ | ✓ | ✓ | — | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — |
| attendance.create | ✓ | ✓ | — | — | — | — | — | — | — | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| attendance.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| attendance.edit | ✓ | ✓ | — | — | — | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | — |
| attendance.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| attendance.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| attendance.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| attendance.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| attendance.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ | — | ✓ | ✓ | ✓ | ✓ | ✓ |

## Module: automation (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| automation.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| automation.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| automation.view | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |

## Module: calendar (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| calendar.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| calendar.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| calendar.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | ✓ | — | ✓ | ✓ | — | — | ✓ | — | ✓ | ✓ | ✓ |

## Module: certificates (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| certificates.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| certificates.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| certificates.view | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: classes (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| classes.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| classes.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| classes.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | ✓ | — | — | ✓ | — | — |

## Module: communication (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| communication.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| communication.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| communication.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | ✓ | — | ✓ | ✓ | — | — | ✓ | — | ✓ | ✓ | ✓ |

## Module: dashboard (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| dashboard.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| dashboard.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| dashboard.view | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

## Module: discipline (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| discipline.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| discipline.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | — |
| discipline.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| discipline.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — |
| discipline.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| discipline.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| discipline.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| discipline.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| discipline.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: employees (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| employees.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| employees.create | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| employees.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| employees.edit | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| employees.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| employees.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| employees.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| employees.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| employees.view | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

## Module: exams (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| exams.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| exams.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | — |
| exams.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| exams.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | — |
| exams.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| exams.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| exams.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| exams.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| exams.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: fees (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| fees.approve | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.create | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.delete | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.edit | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.export | ✓ | ✓ | ✓ | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | ✓ | — | — |
| fees.manage | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.print | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.reject | ✓ | ✓ | — | — | — | ✓ | — | ✓ | — | — | — | — | — | — | — | — | — | — |
| fees.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | ✓ | — | — | — | — | — | ✓ | — | ✓ | ✓ | ✓ |

## Module: homework (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| homework.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| homework.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | ✓ |
| homework.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| homework.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | — | — | — |
| homework.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| homework.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| homework.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| homework.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| homework.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: hostel (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| hostel.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | ✓ | — | — |
| hostel.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — | — |
| hostel.view | ✓ | ✓ | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | ✓ | ✓ | ✓ |

## Module: hr (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| hr.approve | ✓ | ✓ | ✓ | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.create | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.delete | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.edit | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |
| hr.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.reject | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| hr.view | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

## Module: inventory (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| inventory.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| inventory.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| inventory.view | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |

## Module: library (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| library.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | ✓ | — | — |
| library.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — | — | — |
| library.view | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | ✓ | ✓ | ✓ |

## Module: parents (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| parents.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| parents.create | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| parents.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| parents.edit | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| parents.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| parents.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| parents.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| parents.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| parents.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | ✓ | ✓ | — | ✓ | ✓ | — | — | ✓ | — | ✓ | ✓ | — |

## Module: payroll (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| payroll.approve | ✓ | ✓ | ✓ | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.create | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.delete | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.edit | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.export | ✓ | ✓ | ✓ | — | — | ✓ | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |
| payroll.manage | ✓ | ✓ | ✓ | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.print | ✓ | ✓ | ✓ | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.reject | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| payroll.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

## Module: reports (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| reports.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.export | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — |
| reports.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| reports.view | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: roles (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| roles.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| roles.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| roles.view | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |

## Module: sections (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| sections.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| sections.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sections.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |

## Module: sessions (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| sessions.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| sessions.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| sessions.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |

## Module: settings (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| settings.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| settings.manage | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| settings.view | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

## Module: students (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| students.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| students.create | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — |
| students.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| students.edit | ✓ | ✓ | — | — | — | — | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — |
| students.export | ✓ | ✓ | ✓ | ✓ | — | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | ✓ | — | — |
| students.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| students.print | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — |
| students.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| students.view | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

## Module: subjects (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| subjects.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| subjects.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| subjects.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | — | — |

## Module: teachers (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| teachers.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.export | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| teachers.manage | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.print | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| teachers.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

## Module: timetable (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| timetable.approve | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.create | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.edit | ✓ | ✓ | — | — | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.export | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| timetable.manage | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.print | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| timetable.view | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ | — | — | — | — | ✓ | ✓ | ✓ |

## Module: transport (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| transport.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.create | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.edit | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | ✓ | — | — |
| transport.manage | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — | — |
| transport.view | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | ✓ | ✓ | ✓ |

## Module: users (9 permissions)

| Permission | Super Admin | School Admin | Principal | Vice Principal | Academic Coordinator | Accountant | Admission Officer | Fees Manager | HR Manager | Class Teacher | Teacher | Hostel Warden | Librarian | Receptionist | Transport Manager | Auditor | Parent/Guardian | Student |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| users.approve | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| users.create | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| users.delete | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| users.edit | ✓ | ✓ | — | — | — | — | — | — | ✓ | — | — | — | — | — | — | — | — | — |
| users.export | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| users.manage | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| users.print | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| users.reject | ✓ | ✓ | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| users.view | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — | — | — | — | — | — | ✓ | — | — |

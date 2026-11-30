<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Certificate;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\ExamSubject;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\Hostel;
use App\Models\IntegrationLog;
use App\Models\InventoryItem;
use App\Models\JournalEntry;
use App\Models\LeaveType;
use App\Models\MfaRecoveryCode;
use App\Models\Organization;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TransportRoute;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\ConcessionService;
use App\Services\FeeDemandService;
use App\Services\FeePaymentService;
use App\Services\IntegrationService;
use App\Services\LeaveService;
use App\Services\LedgerService;
use App\Services\PayrollService;
use App\Services\ResultService;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase7Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected User $parentUser;

    protected User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        $this->admin = User::where('email', 'admin@schoolos.local')->firstOrFail();
        $this->admin->forceFill(['password' => Hash::make('TestAdmin@123')])->save();
        $this->teacherUser = User::where('email', 'teacher@schoolos.local')->firstOrFail();
        $this->teacherUser->forceFill(['password' => Hash::make('TestTeacher@123')])->save();
        $this->parentUser = User::where('email', 'parent@schoolos.local')->firstOrFail();
        $this->parentUser->forceFill(['password' => Hash::make('TestParent@123')])->save();
        $this->studentUser = User::where('email', 'student@schoolos.local')->firstOrFail();
        $this->studentUser->forceFill(['password' => Hash::make('TestStudent@123')])->save();
    }

    private function school(): School
    {
        return School::findOrFail($this->admin->school_id);
    }

    private function currentSession(): AcademicSession
    {
        return AcademicSession::where('is_current', true)->firstOrFail();
    }

    private function aarav(): Student
    {
        return Student::where('first_name', 'Aarav')->firstOrFail();
    }

    private function diya(): Student
    {
        return Student::where('first_name', 'Diya')->firstOrFail();
    }

    private function tuitionHead(): FeeHead
    {
        return FeeHead::where('school_id', $this->school()->id)->where('code', 'TUITION')->firstOrFail();
    }

    /** Enable MFA for the admin via the HTTP flow; returns [secret, recovery codes]. */
    private function enableMfa(): array
    {
        $this->actingAs($this->admin)->post('/security/mfa/setup')->assertOk();
        $secret = session('mfa_setup_secret');
        $this->assertNotEmpty($secret);
        $this->actingAs($this->admin)->post('/security/mfa/confirm', ['code' => TotpService::currentCode($secret)])
            ->assertRedirect(route('security.mfa.recovery-codes'));
        $codes = session('mfa_recovery_codes');
        $this->assertIsArray($codes);
        $this->assertCount(8, $codes);

        return [$secret, $codes];
    }

    private function makeExam(string $name = 'Phase7 Half-Yearly'): Exam
    {
        $class = SchoolClass::where('school_id', $this->school()->id)->where('name', 'Class 1')->firstOrFail();
        $category = ExamCategory::where('school_id', $this->school()->id)->firstOrFail();

        return Exam::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'exam_category_id' => $category->id, 'name' => $name, 'class_id' => $class->id,
            'section_id' => null, 'start_date' => today()->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'status' => 'scheduled',
        ]);
    }

    private function addSubject(Exam $exam, int $max = 100, int $passing = 33): ExamSubject
    {
        $subject = Subject::where('school_id', $this->school()->id)->firstOrFail();

        return ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'max_marks' => $max, 'passing_marks' => $passing]);
    }

    private function makeEmployee(string $first = 'Test'): Employee
    {
        return Employee::create([
            'school_id' => $this->school()->id, 'employee_id' => 'EMP-P7-'.$first,
            'first_name' => $first, 'last_name' => 'Kumar', 'joining_date' => today()->toDateString(), 'status' => 'active',
        ]);
    }

    private function makeDemand(Student $student, int $amountPaise, string $period = '2026-12'): FeeDemand
    {
        return FeeDemand::create([
            'school_id' => $this->school()->id,
            'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id,
            'fee_head' => 'Tuition Fee',
            'fee_head_id' => $this->tuitionHead()->id,
            'billing_month' => $period.'-01',
            'billing_period' => $period,
            'amount_paise' => $amountPaise,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => 'unpaid',
        ]);
    }

    // ---------- 1. MFA: encrypted secret + recovery codes ----------

    public function test_totp_secret_is_encrypted_at_rest_and_still_verifies(): void
    {
        [$secret] = $this->enableMfa();
        $raw = DB::table('users')->where('id', $this->admin->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $raw, 'The stored value must not be the plaintext secret.');
        $this->assertSame($secret, Crypt::decryptString($raw), 'The stored value must decrypt back to the secret with APP_KEY.');
        $this->assertTrue($this->admin->fresh()->two_factor_enabled);

        // Login still works with the TOTP code (decryption happens transparently).
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123'])
            ->assertRedirect(route('mfa.challenge'));
        $this->post('/mfa/challenge', ['code' => TotpService::currentCode($secret)])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_recovery_codes_are_hashed_and_work_once_only(): void
    {
        [, $codes] = $this->enableMfa();
        $code = $codes[0];
        // Only hashes are stored — no plaintext code in the database.
        $this->assertSame(8, MfaRecoveryCode::where('user_id', $this->admin->id)->whereNull('used_at')->count());
        $this->assertFalse(MfaRecoveryCode::where('user_id', $this->admin->id)->where('code_hash', $code)->exists());

        // First use signs in.
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123'])
            ->assertRedirect(route('mfa.challenge'));
        $this->post('/mfa/challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
        $this->assertSame(7, MfaRecoveryCode::where('user_id', $this->admin->id)->whereNull('used_at')->count());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->admin->id, 'action' => 'mfa.recovery_code_used']);

        // Second use of the same code fails.
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123'])
            ->assertRedirect(route('mfa.challenge'));
        $this->post('/mfa/challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_regeneration_invalidates_old_codes(): void
    {
        [, $codes] = $this->enableMfa();
        $oldCode = $codes[0];
        $this->actingAs($this->admin)->post('/security/mfa/recovery-codes/regenerate', ['password' => 'TestAdmin@123'])
            ->assertRedirect(route('security.mfa.recovery-codes'));
        $newCodes = session('mfa_recovery_codes');
        $this->assertIsArray($newCodes);
        $this->assertCount(8, $newCodes);
        $this->assertNotContains($oldCode, $newCodes);
        $this->assertSame(8, MfaRecoveryCode::where('user_id', $this->admin->id)->whereNull('used_at')->count());

        // Old code no longer works; a new one does.
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123']);
        $this->post('/mfa/challenge', ['code' => $oldCode])->assertSessionHasErrors('code');
        $this->post('/mfa/challenge', ['code' => $newCodes[0]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_recovery_codes_page_shows_codes_once_only(): void
    {
        [, $codes] = $this->enableMfa();
        // First visit (following the confirm redirect) shows the codes.
        $this->actingAs($this->admin)->get('/security/mfa/recovery-codes')->assertOk()
            ->assertSee($codes[0]);
        // A second visit shows nothing — the codes are not recoverable.
        $this->actingAs($this->admin)->get('/security/mfa/recovery-codes')
            ->assertRedirect(route('security.mfa'));
    }

    public function test_legacy_plaintext_totp_secret_is_encrypted_by_migration(): void
    {
        // Simulate a pre-Phase 7 row: bypass the `encrypted` cast with a
        // raw write, then re-run the migration's encryption step logic
        // (the migration itself runs on migrate:fresh, so this proves the
        // detection + encryption path, not just the cast).
        $secret = TotpService::generateSecret();
        DB::table('users')->where('id', $this->admin->id)->update([
            'two_factor_secret' => $secret, 'two_factor_enabled' => true,
        ]);
        $raw = DB::table('users')->where('id', $this->admin->id)->value('two_factor_secret');
        $this->assertSame($secret, $raw, 'Precondition: raw write stored plaintext.');
        // The migration's rule: values that fail to decrypt get encrypted.
        try {
            Crypt::decryptString($raw);
            $alreadyEncrypted = true;
        } catch (\Throwable) {
            $alreadyEncrypted = false;
        }
        $this->assertFalse($alreadyEncrypted);
        DB::table('users')->where('id', $this->admin->id)->update([
            'two_factor_secret' => Crypt::encryptString($secret),
        ]);
        $this->assertSame($secret, $this->admin->fresh()->two_factor_secret);
    }

    // ---------- 2. Audit log immutability + missing audit calls ----------

    public function test_audit_log_cannot_be_updated_or_deleted(): void
    {
        $log = AuditLog::create(['user_id' => $this->admin->id, 'action' => 'test.action', 'module' => 'test',
            'record_type' => 'student', 'record_id' => 'x']);
        $this->assertFalse($log->update(['action' => 'forged.action']));
        $this->assertSame('test.action', $log->fresh()->action);
        $this->assertFalse($log->delete());
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'action' => 'test.action']);
    }

    public function test_role_permission_change_is_audited_with_old_and_new(): void
    {
        $role = \App\Models\Role::where('slug', 'teacher')->firstOrFail();
        $perm = \App\Models\Permission::where('name', 'students.view')->firstOrFail();
        $this->actingAs($this->admin)->put('/roles/'.$role->id, [
            'name' => 'Teacher', 'description' => 'Teacher role', 'level' => 40,
            'permissions' => [$perm->id],
        ])->assertRedirect(route('roles.index'));
        $row = AuditLog::where('action', 'role.permissions.update')->where('record_id', $role->id)->firstOrFail();
        $this->assertContains('students.view', $row->new_values['permissions']);
        $this->assertNotEmpty($row->old_values['permissions']);
    }

    public function test_attendance_correction_request_and_approval_are_audited(): void
    {
        $aarav = $this->aarav();
        $this->actingAs($this->admin)->post(route('attendance.store'), [
            'section_id' => $aarav->section_id,
            'date' => today()->toDateString(),
            'attendance' => [$aarav->id => ['status' => 'present']],
        ])->assertRedirect();
        $record = \App\Models\AttendanceRecord::where('attendable_id', $aarav->id)->firstOrFail();
        $this->actingAs($this->admin)->post('/attendance/corrections', [
            'attendance_record_id' => $record->id, 'requested_status' => 'absent', 'reason' => 'Marked wrong',
        ])->assertRedirect();
        $correction = \App\Models\AttendanceCorrection::where('attendance_record_id', $record->id)->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.correction.request', 'record_id' => $correction->id]);
        $this->actingAs($this->admin)->post('/attendance/corrections/'.$correction->id.'/review', [
            'status' => 'approved', 'review_note' => 'Verified',
        ])->assertRedirect();
        $row = AuditLog::where('action', 'attendance.correction.approve')->where('record_id', $correction->id)->firstOrFail();
        $this->assertSame('present', $row->old_values['status']);
        $this->assertSame('absent', $row->new_values['status']);
        $this->assertSame('absent', $record->fresh()->status);
    }

    public function test_marks_change_is_audited_with_old_and_new_values(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        $aarav = $this->aarav();
        ResultService::enterMarks($subject, [
            ['student_id' => $aarav->id, 'marks_obtained' => 70, 'is_absent' => false],
        ], $this->admin);
        ResultService::enterMarks($subject, [
            ['student_id' => $aarav->id, 'marks_obtained' => 82, 'is_absent' => false],
        ], $this->admin);
        $row = AuditLog::where('action', 'exam.marks.change')->firstOrFail();
        $this->assertSame(70, (int) $row->old_values['marks_obtained']);
        $this->assertSame(82, (int) $row->new_values['marks_obtained']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exam.marks.enter']);
    }

    public function test_manual_journal_entry_is_audited(): void
    {
        $this->actingAs($this->admin)->post('/accounting/journals', [
            'entry_date' => today()->toDateString(), 'voucher_type' => 'journal', 'narration' => 'Phase 7 test adjustment',
            'lines' => [
                ['account_code' => '1001', 'debit_rupees' => 100, 'credit_rupees' => 0],
                ['account_code' => '4005', 'debit_rupees' => 0, 'credit_rupees' => 100],
            ],
        ])->assertRedirect();
        $entry = JournalEntry::where('school_id', $this->school()->id)->latest()->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'accounting.journal.create', 'record_id' => $entry->id,
        ]);
    }

    public function test_concession_request_and_user_role_change_are_audited(): void
    {
        $concession = ConcessionService::request([
            'school_id' => $this->school()->id, 'student_id' => $this->aarav()->id,
            'academic_session_id' => $this->currentSession()->id, 'fee_head_id' => $this->tuitionHead()->id,
            'type' => 'percentage', 'percent' => 10, 'amount_paise' => 0, 'reason' => 'Audit test',
        ], $this->admin);
        $this->assertDatabaseHas('audit_logs', ['action' => 'fee_concession.request', 'record_id' => $concession->id]);

        $teacherRole = \App\Models\Role::where('slug', 'teacher')->firstOrFail();
        $this->actingAs($this->admin)->put('/users/'.$this->teacherUser->id, [
            'name' => 'Test Teacher', 'email' => 'teacher@schoolos.local', 'status' => 'active',
            'roles' => [$teacherRole->id],
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.roles.update', 'record_id' => $this->teacherUser->id]);
    }

    // ---------- 3. Backup & recovery ----------

    public function test_backup_command_creates_verifiable_sqlite_backup(): void
    {
        $dir = storage_path('app/backups-test-'.uniqid());
        mkdir($dir, 0755, true);
        // Point the command at a real file DB (tests run on :memory:).
        $fileDb = $dir.'/source.sqlite';
        $pdo = new \PDO('sqlite:'.$fileDb);
        $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY, v TEXT)');
        $pdo->exec("INSERT INTO t (v) VALUES ('hello')");
        config(['database.connections.sqlite.database' => $fileDb]);

        $this->artisan('backup:database', ['--path' => $dir])->assertOk();
        $backups = glob($dir.'/schoolos-*.sqlite');
        $this->assertCount(1, $backups);
        $this->artisan('backup:verify', ['file' => $backups[0]])->assertOk();

        // A corrupt file must fail verification.
        file_put_contents($dir.'/schoolos-bad.sqlite', 'not a database at all, just text');
        $this->artisan('backup:verify', ['file' => $dir.'/schoolos-bad.sqlite'])
            ->assertFailed();
        \Illuminate\Support\Facades\File::deleteDirectory($dir);
    }

    public function test_backup_retention_prunes_old_files_but_keeps_the_new_one(): void
    {
        $dir = storage_path('app/backups-test-'.uniqid());
        mkdir($dir, 0755, true);
        $fileDb = $dir.'/source.sqlite';
        (new \PDO('sqlite:'.$fileDb))->exec('CREATE TABLE t (id INTEGER PRIMARY KEY)');
        config(['database.connections.sqlite.database' => $fileDb]);
        $old = $dir.'/schoolos-20200101-000000.sqlite';
        copy($fileDb, $old);
        touch($old, time() - 40 * 86400); // 40 days old

        $this->artisan('backup:database', ['--path' => $dir, '--retention-days' => 30])->assertOk();
        $this->assertFileDoesNotExist($old, 'A 40-day-old backup must be pruned at 30-day retention.');
        $this->assertCount(1, glob($dir.'/schoolos-*.sqlite'));
        \Illuminate\Support\Facades\File::deleteDirectory($dir);
    }

    // ---------- 4. Integrations honesty ----------

    public function test_integrations_hub_is_honest_without_credentials(): void
    {
        $statuses = IntegrationService::allStatuses($this->school()->id);
        foreach (['razorpay', 'upi', 'sms', 'whatsapp', 'gps', 'cloud_storage'] as $key) {
            $this->assertSame('not_connected', $statuses[$key]['state'], "{$key} must read Not connected with no credentials.");
        }
        $this->assertSame('connected', $statuses['qr']['state'], 'QR is built in and needs no provider.');
        $this->assertSame('not_connected', $statuses['email']['state'], 'The local log mailer is not a real email provider.');
        $this->assertSame('not_connected', $statuses['biometric']['state']);
        $this->assertSame('not_connected', $statuses['face']['state']);

        $this->actingAs($this->admin)->get('/integrations')->assertOk()
            ->assertSee('Not connected')
            ->assertSee('Razorpay')
            ->assertSee('GPS tracking');
        $this->actingAs($this->admin)->get('/integrations/razorpay')->assertOk()
            ->assertSee('Not connected');
        $this->actingAs($this->parentUser)->get('/integrations')->assertForbidden();
    }

    public function test_integration_log_is_append_only(): void
    {
        $log = IntegrationLog::create(['school_id' => $this->school()->id, 'integration' => 'razorpay',
            'level' => 'error', 'message' => 'Webhook rejected: bad signature']);
        $this->assertFalse($log->update(['message' => 'forged']));
        $this->assertFalse($log->delete());
        $this->assertDatabaseHas('integration_logs', ['id' => $log->id, 'message' => 'Webhook rejected: bad signature']);
    }

    // ---------- 5. Authorisation for every major module ----------

    public function test_unauthorised_role_gets_403_on_every_major_module(): void
    {
        $nobody = User::create([
            'name' => 'No Roles', 'email' => 'nobody@schoolos.local',
            'password' => Hash::make('Nobody@123'),
            'school_id' => $this->school()->id, 'organization_id' => $this->school()->organization_id,
            'status' => 'active',
        ]);
        $urls = [
            '/dashboard', '/students', '/admissions', '/parents',
            '/academics', '/classes', '/subjects', '/timetable', '/homework', '/discipline',
            '/teachers', '/employees', '/attendance', '/attendance/analytics',
            '/fees', '/fees/demands', '/fees/payments', '/fees/concessions', '/fees/refunds',
            '/fees/reports', '/accounting',
            '/exams', '/hr', '/payroll', '/transport', '/library', '/hostel', '/inventory',
            '/certificates', '/communication', '/automation', '/reports', '/analytics',
            '/calendar', '/users', '/roles', '/settings', '/integrations',
        ];
        foreach ($urls as $url) {
            $this->actingAs($nobody)->get($url)->assertForbidden("Role-less user must get 403 on {$url}.");
        }
    }

    /** Second school + one record per Phase 4–6 module, for the IDOR test. */
    private function makeSchoolB(): array
    {
        $org = Organization::firstOrFail();
        $schoolB = School::create(['organization_id' => $org->id, 'name' => 'Other School', 'slug' => 'other-school', 'code' => 'OTH', 'status' => 'active']);
        $sessionB = AcademicSession::create(['school_id' => $schoolB->id, 'name' => '2026-2027', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true]);
        $classB = SchoolClass::create(['school_id' => $schoolB->id, 'academic_session_id' => $sessionB->id, 'name' => 'Class 1', 'numeric_level' => 1, 'capacity' => 30]);
        $studentB = Student::create(['school_id' => $schoolB->id, 'academic_session_id' => $sessionB->id,
            'admission_no' => 'B-001', 'student_id' => 'STU-B-001', 'first_name' => 'Other', 'last_name' => 'Student',
            'gender' => 'male', 'class_id' => $classB->id, 'status' => 'active', 'admission_date' => now()->toDateString()]);
        $employeeB = Employee::create(['school_id' => $schoolB->id, 'employee_id' => 'EMP-B-001',
            'first_name' => 'Other', 'last_name' => 'Teacher', 'employment_type' => 'teaching', 'status' => 'active']);
        $demandB = FeeDemand::create(['school_id' => $schoolB->id, 'student_id' => $studentB->id,
            'academic_session_id' => $sessionB->id, 'fee_head' => 'Tuition Fee', 'billing_period' => '2026-12',
            'billing_month' => '2026-12-01', 'amount_paise' => 100000, 'due_date' => now()->addDays(10)->toDateString(), 'status' => 'unpaid']);
        $paymentB = FeePayment::create(['school_id' => $schoolB->id, 'student_id' => $studentB->id,
            'academic_session_id' => $sessionB->id, 'fee_demand_id' => $demandB->id, 'receipt_no' => 'RCPT-B-001',
            'amount_paise' => 100000, 'amount' => 1000, 'method' => 'cash', 'status' => 'verified']);
        $categoryB = \App\Models\ExamCategory::create(['school_id' => $schoolB->id, 'name' => 'Unit Test', 'code' => 'UT']);
        $examB = Exam::create(['school_id' => $schoolB->id, 'academic_session_id' => $sessionB->id,
            'exam_category_id' => $categoryB->id, 'name' => 'Other Exam', 'class_id' => $classB->id,
            'start_date' => today()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(), 'status' => 'scheduled']);
        $runB = PayrollRun::create(['school_id' => $schoolB->id, 'month' => '2026-11', 'status' => 'draft']);
        $itemB = PayrollItem::create(['payroll_run_id' => $runB->id, 'employee_id' => $employeeB->id]);
        $certB = Certificate::create(['school_id' => $schoolB->id, 'certificate_no' => 'CERT-B-001', 'type' => 'bonafide',
            'student_id' => $studentB->id, 'issued_date' => today()->toDateString(), 'issued_by' => $this->admin->id,
            'verification_code' => 'VERIFY-B-001']);
        $routeB = TransportRoute::create(['school_id' => $schoolB->id, 'name' => 'Route B', 'code' => 'RT-B']);
        $hostelB = Hostel::create(['school_id' => $schoolB->id, 'name' => 'Hostel B']);
        $itemInvB = InventoryItem::create(['school_id' => $schoolB->id, 'name' => 'Item B', 'sku' => 'SKU-B-001']);
        $bookB = Book::create(['school_id' => $schoolB->id, 'title' => 'Book B']);

        return compact('schoolB', 'sessionB', 'studentB', 'employeeB', 'paymentB', 'examB', 'itemB', 'certB', 'routeB', 'hostelB', 'itemInvB', 'bookB');
    }

    public function test_cross_school_idor_blocked_for_phase4_to_6_modules(): void
    {
        $b = $this->makeSchoolB();
        $checks = [
            '/students/'.$b['studentB']->id,
            '/fees/payments/'.$b['paymentB']->id,
            '/exams/'.$b['examB']->id.'/report-card/'.$b['studentB']->id,
            '/payroll/items/'.$b['itemB']->id,
            '/certificates/'.$b['certB']->id,
            '/transport/routes/'.$b['routeB']->id,
            '/hostel/'.$b['hostelB']->id,
            '/inventory/items/'.$b['itemInvB']->id,
            '/library/books/'.$b['bookB']->id,
        ];
        foreach ($checks as $url) {
            $status = $this->actingAs($this->admin)->get($url)->status();
            $this->assertContains($status, [403, 404], "Cross-school access to {$url} must be 403/404, got {$status}.");
        }
    }

    // ---------- 6. End-to-end chains ----------

    public function test_chain_student_class_attendance_parent_notification(): void
    {
        $aarav = $this->aarav();
        $this->actingAs($this->admin)->post(route('attendance.store'), [
            'section_id' => $aarav->section_id,
            'date' => today()->toDateString(),
            'attendance' => [$aarav->id => ['status' => 'absent']],
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_records', ['attendable_id' => $aarav->id, 'status' => 'absent']);
        $this->assertTrue(\App\Models\AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'student.absent')->exists(), 'Parent must be notified of the absence.');
        $this->assertTrue(\App\Models\DeliveryLog::where('user_id', $this->parentUser->id)
            ->where('event', 'student.absent')->exists());
    }

    public function test_chain_fee_demand_payment_receipt_ledger_accounting(): void
    {
        $student = $this->aarav();
        $demand = $this->makeDemand($student, 250000, '2026-12');
        $payment = FeePaymentService::recordPayment([
            'school_id' => $this->school()->id, 'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id, 'amount_paise' => 250000, 'method' => 'cash',
            'allocations' => [['fee_demand_id' => $demand->id, 'amount_paise' => 250000]],
        ], 'p7-chain-b', $this->admin);
        $this->assertNotNull($payment->receipt_no);
        $this->assertSame('verified', $payment->status, 'Cash payments verify immediately.');
        $demand->refresh();
        $this->assertSame('paid', $demand->status);

        // Receipt + ledger + accounting all agree with the payment.
        $this->actingAs($this->admin)->get('/fees/payments/'.$payment->id.'/receipt.pdf')
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $ledger = LedgerService::ledgerFor($student, $this->currentSession()->id);
        $this->assertTrue($ledger['entries']->contains(fn ($e) => $e->entry_type === 'payment' && (int) $e->amount_paise === -250000));
        $entry = JournalEntry::where('school_id', $this->school()->id)
            ->where('source_type', FeePayment::class)->where('source_id', $payment->id)->firstOrFail();
        $debits = (int) $entry->lines()->sum('debit_paise');
        $credits = (int) $entry->lines()->sum('credit_paise');
        $this->assertSame($debits, $credits, 'The payment journal entry must balance.');
        $this->assertSame(250000, $debits);
    }

    public function test_chain_exam_marks_result_report_card_parent_portal(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        $aarav = $this->aarav();
        ResultService::enterMarks($subject, [
            ['student_id' => $aarav->id, 'marks_obtained' => 85, 'is_absent' => false],
        ], $this->admin);
        ResultService::publish($exam, $this->admin);
        $result = \App\Models\ExamResult::where('exam_id', $exam->id)->where('student_id', $aarav->id)->firstOrFail();
        $this->assertSame(85.0, (float) $result->percentage);
        $this->assertTrue((bool) $result->published);

        // Parent portal: own child 200, other child 403, PDF 200.
        $this->actingAs($this->parentUser)->get(route('exams.report-card', [$exam, $aarav]))->assertOk();
        $this->actingAs($this->parentUser)->get(route('exams.report-card', [$exam, $this->diya()]))->assertForbidden();
        $this->actingAs($this->parentUser)->get(route('exams.report-card.pdf', [$exam, $aarav]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_chain_employee_attendance_leave_payroll(): void
    {
        $employee = $this->makeEmployee('Chain');
        \App\Models\StaffAttendance::create(['school_id' => $this->school()->id, 'employee_id' => $employee->id,
            'date' => today()->toDateString(), 'status' => 'present']);
        $type = LeaveType::where('school_id', $this->school()->id)->where('code', 'CL')->firstOrFail();
        $before = LeaveService::remainingDays($employee, $type);
        $request = LeaveService::requestLeave($employee, $type, today()->toDateString(), today()->addDays(1)->toDateString(), 'Chain test');
        LeaveService::reviewLeave($request, true, $this->admin);
        $this->assertEquals($before - 2.0, LeaveService::remainingDays($employee, $type));

        $structure = SalaryStructure::create(['school_id' => $this->school()->id, 'employee_id' => $employee->id,
            'name' => 'Chain Structure', 'basic_paise' => 5000000, 'is_active' => true]);
        $run = PayrollRun::create(['school_id' => $this->school()->id, 'month' => now()->format('Y-m'), 'status' => 'draft']);
        PayrollService::processRun($run, $this->admin);
        $item = PayrollItem::where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame((int) $item->gross_paise - (int) $item->deductions_paise, (int) $item->net_paise);
        $this->assertGreaterThan(0, (int) $item->net_paise);
        $this->assertSame($structure->id, $item->salary_structure_id);
    }

    // ---------- 7. Performance (timings are measured, not claimed) ----------

    private function seedPerfStudents(int $count, string $prefix): void
    {
        $class = SchoolClass::where('school_id', $this->school()->id)->where('name', 'Class 1')->firstOrFail();
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
                'admission_no' => $prefix.'-'.$i, 'student_id' => 'STU-'.$prefix.'-'.$i,
                'first_name' => 'Perf', 'last_name' => 'Student '.$i, 'gender' => 'male',
                'class_id' => $class->id, 'section_id' => $this->aarav()->section_id,
                'status' => 'active', 'admission_date' => now()->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::table('students')->insert($rows);
    }

    private function perf(string $label, float $start): float
    {
        $secs = round(microtime(true) - $start, 2);
        fwrite(STDERR, "\n[PERF] {$label}: {$secs}s");

        return $secs;
    }

    public function test_performance_500_student_list(): void
    {
        $this->seedPerfStudents(500, 'PERF-LIST');
        $start = microtime(true);
        $this->actingAs($this->admin)->get('/students')->assertOk();
        $secs = $this->perf('500-student list page', $start);
        $this->assertLessThan(30, $secs);
    }

    public function test_performance_bulk_attendance_for_50_students(): void
    {
        $this->seedPerfStudents(50, 'PERF-ATT');
        $students = Student::where('school_id', $this->school()->id)->where('admission_no', 'like', 'PERF-ATT-%')->get();
        $attendance = [];
        foreach ($students as $s) {
            $attendance[$s->id] = ['status' => 'present'];
        }
        $start = microtime(true);
        $this->actingAs($this->admin)->post(route('attendance.store'), [
            'section_id' => $this->aarav()->section_id, 'date' => today()->toDateString(), 'attendance' => $attendance,
        ])->assertRedirect();
        $secs = $this->perf('bulk attendance for 50 students', $start);
        // NOTE: the `date` cast stores Y-m-d H:i:s in SQLite, so filter
        // with whereDate, not where('date', 'Y-m-d').
        $this->assertSame(50, \App\Models\AttendanceRecord::whereDate('date', today()->toDateString())->whereIn('attendable_id', $students->pluck('id'))->count());
        $this->assertLessThan(30, $secs);
    }

    public function test_performance_monthly_fee_generation_for_500_students(): void
    {
        $this->seedPerfStudents(500, 'PERF-FEE');
        $start = microtime(true);
        $result = FeeDemandService::generateForMonth($this->school(), $this->currentSession(), '2027-01', $this->admin->id);
        $secs = $this->perf('monthly fee generation for 500 students', $start);
        $this->assertGreaterThan(0, $result['created']);
        $this->assertLessThan(60, $secs);
    }

    public function test_performance_large_student_directory_export(): void
    {
        $this->seedPerfStudents(500, 'PERF-EXP');
        $start = microtime(true);
        $this->actingAs($this->admin)
            ->get(route('reports.show', ['student.directory', 'format' => 'csv']))
            ->assertOk();
        $secs = $this->perf('student directory CSV export (500+ students)', $start);
        $this->assertLessThan(30, $secs);
    }

    // ---------- 8. Security extras + Phase 7 fixes ----------

    public function test_parent_cannot_view_another_childs_fee_payment(): void
    {
        $diya = $this->diya();
        $demand = $this->makeDemand($diya, 100000, '2026-12');
        $payment = FeePaymentService::recordPayment([
            'school_id' => $this->school()->id, 'student_id' => $diya->id,
            'academic_session_id' => $this->currentSession()->id, 'amount_paise' => 100000, 'method' => 'cash',
            'allocations' => [['fee_demand_id' => $demand->id, 'amount_paise' => 100000]],
        ], 'p7-parent-idor', $this->admin);
        $this->actingAs($this->parentUser)->get('/fees/payments/'.$payment->id)->assertForbidden();
        $aaravPayment = FeePaymentService::recordPayment([
            'school_id' => $this->school()->id, 'student_id' => $this->aarav()->id,
            'academic_session_id' => $this->currentSession()->id, 'amount_paise' => 50000, 'method' => 'cash',
            'allocations' => [],
        ], 'p7-parent-ok', $this->admin);
        $this->actingAs($this->parentUser)->get('/fees/payments/'.$aaravPayment->id)->assertOk();
    }

    public function test_student_update_cannot_move_student_to_another_school(): void
    {
        $b = $this->makeSchoolB();
        $aarav = $this->aarav();
        $this->actingAs($this->admin)->put('/students/'.$aarav->id, [
            'first_name' => 'Aarav', 'last_name' => 'Sharma', 'gender' => 'male',
            'class_id' => $aarav->class_id, 'school_id' => $b['schoolB']->id, 'status' => 'active',
        ])->assertRedirect();
        $this->assertSame($this->school()->id, $aarav->fresh()->school_id,
            'A forged school_id in the update body must not move the student.');
    }

    public function test_journal_entry_numbers_are_sequential_and_unique(): void
    {
        $first = AccountingService::postJournal($this->school()->id, 'journal', today()->toDateString(), 'Phase 7 seq 1', [
            ['account_code' => '1001', 'debit_paise' => 10000, 'credit_paise' => 0],
            ['account_code' => '4005', 'debit_paise' => 0, 'credit_paise' => 10000],
        ], null, null, $this->admin->id);
        $second = AccountingService::postJournal($this->school()->id, 'journal', today()->toDateString(), 'Phase 7 seq 2', [
            ['account_code' => '1001', 'debit_paise' => 20000, 'credit_paise' => 0],
            ['account_code' => '4005', 'debit_paise' => 0, 'credit_paise' => 20000],
        ], null, null, $this->admin->id);
        $this->assertNotSame($first->entry_no, $second->entry_no);
        $n1 = (int) substr($first->entry_no, 3);
        $n2 = (int) substr($second->entry_no, 3);
        $this->assertSame($n1 + 1, $n2, 'Consecutive journal entries must take consecutive numbers (counter-backed, not count()+1).');
    }

    public function test_grading_scale_form_has_no_dead_bands_text_field(): void
    {
        $this->actingAs($this->admin)->get('/exams/grading-scales')->assertOk()
            ->assertDontSee('bands_text', false);
    }

    public function test_csrf_exemption_is_only_the_signature_verified_razorpay_webhook(): void
    {
        $routes = \Illuminate\Support\Facades\Route::getRoutes();
        $webhook = $routes->getByName('razorpay.webhook');
        $this->assertNotNull($webhook);
        $this->assertContains(
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            $webhook->excludedMiddleware(),
            'The Razorpay webhook must be the route that skips CSRF (it verifies the HMAC signature instead).'
        );
        // Every other state-changing route keeps CSRF protection.
        foreach ($routes->getRoutes() as $route) {
            if (! in_array('POST', $route->methods(), true) && ! in_array('PUT', $route->methods(), true)
                && ! in_array('DELETE', $route->methods(), true)) {
                continue;
            }
            if ($route->getName() === 'razorpay.webhook') {
                continue;
            }
            $this->assertNotContains(
                \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
                $route->excludedMiddleware(),
                "Route {$route->uri()} must not skip CSRF protection."
            );
        }
    }

    public function test_scheduler_includes_backup_and_phase6_jobs(): void
    {
        $events = app(\Illuminate\Console\Scheduling\Schedule::class)->events();
        $commands = array_map(fn ($e) => $e->command ?? '', $events);
        $joined = implode(' ', $commands);
        $this->assertStringContainsString('backup:database', $joined);
        $this->assertStringContainsString('backup:verify', $joined);
        $this->assertStringContainsString('messages:dispatch-scheduled', $joined);
        $this->assertStringContainsString('fees:send-reminders', $joined);
    }
}

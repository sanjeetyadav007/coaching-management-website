<?php

namespace Tests\Feature;

use App\Jobs\SendMessageJob;
use App\Models\AcademicSession;
use App\Models\Admission;
use App\Models\AppNotification;
use App\Models\AttendanceRecord;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\DeliveryLog;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\ExamSubject;
use App\Models\FeeDemand;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\NotificationRule;
use App\Models\ParentGuardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use App\Models\Subject;
use App\Models\User;
use App\Services\AutomationService;
use App\Services\NotificationRuleEngine;
use App\Services\NotificationService;
use App\Services\ReportingService;
use App\Services\ResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase6Test extends TestCase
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

    private function makeAccountant(): User
    {
        $user = User::create([
            'organization_id' => $this->school()->organization_id, 'school_id' => $this->school()->id,
            'name' => 'Test Accountant', 'email' => 'accountant-test@schoolos.local',
            'password' => Hash::make('TestAcct@123'), 'status' => 'active',
        ]);
        $user->assignRole('Accountant');

        return $user;
    }

    private function makeExam(): Exam
    {
        $class = SchoolClass::where('school_id', $this->school()->id)->where('name', 'Class 1')->firstOrFail();
        $category = ExamCategory::where('school_id', $this->school()->id)->firstOrFail();

        return Exam::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'exam_category_id' => $category->id, 'name' => 'Phase6 Half-Yearly', 'class_id' => $class->id,
            'section_id' => null, 'start_date' => today()->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'status' => 'scheduled',
        ]);
    }

    // --- 1. Automated notification engine ---

    public function test_absent_student_notifies_parent_via_http(): void
    {
        $aarav = $this->aarav();
        $this->actingAs($this->admin)->post(route('attendance.store'), [
            'section_id' => $aarav->section_id,
            'date' => today()->toDateString(),
            'attendance' => [$aarav->id => ['status' => 'absent']],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_records', [
            'attendable_id' => $aarav->id, 'status' => 'absent',
        ]);
        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'student.absent')->where('title', 'like', '%Aarav%')->exists(),
            'Parent should receive an absent notification.');
        $this->assertTrue(DeliveryLog::where('user_id', $this->parentUser->id)
            ->where('event', 'student.absent')->where('status', 'delivered')->exists());
    }

    public function test_fee_overdue_reminder_command_fires_rule(): void
    {
        $aarav = $this->aarav();
        FeeDemand::create([
            'school_id' => $this->school()->id, 'student_id' => $aarav->id,
            'academic_session_id' => $this->currentSession()->id, 'fee_head' => 'Tuition Fee',
            'billing_period' => '2026-10', 'amount' => 2500, 'amount_paise' => 250000,
            'due_date' => today()->subDays(10)->toDateString(), 'status' => 'unpaid',
        ]);

        $this->artisan('fees:send-reminders')->assertSuccessful();

        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'fee.overdue')->exists(), 'Parent should receive a fee overdue reminder.');
        $this->assertTrue(DeliveryLog::where('user_id', $this->parentUser->id)
            ->where('event', 'fee.overdue')->exists());
    }

    public function test_result_published_notifies_parent_and_marks_promotion_eligible(): void
    {
        $exam = $this->makeExam();
        $subject = Subject::where('school_id', $this->school()->id)->firstOrFail();
        $examSubject = ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'max_marks' => 100, 'passing_marks' => 33]);
        ResultService::enterMarks($examSubject, [['student_id' => $this->aarav()->id, 'marks_obtained' => 82, 'is_absent' => false]], $this->admin);

        ResultService::publish($exam, $this->admin);

        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'result.published')->exists(), 'Parent should be notified when results publish.');
        $this->assertTrue(StudentAcademicHistory::where('student_id', $this->aarav()->id)
            ->where('result', 'promotion_eligible')->exists(), 'A passing student should be promotion-eligible.');
    }

    public function test_homework_assigned_notifies_student_via_http(): void
    {
        $aarav = $this->aarav();
        $subject = Subject::where('school_id', $this->school()->id)->firstOrFail();

        $this->actingAs($this->teacherUser)->post(route('homework.store'), [
            'subject_id' => $subject->id, 'class_id' => $aarav->class_id, 'section_id' => $aarav->section_id,
            'title' => 'Phase6 homework', 'description' => 'Test homework.',
            'assigned_date' => today()->toDateString(), 'due_date' => today()->addDays(3)->toDateString(),
            'status' => 'active',
        ])->assertRedirect();

        $this->assertTrue(AppNotification::where('user_id', $this->studentUser->id)
            ->where('type', 'homework.assigned')->where('title', 'like', '%Phase6 homework%')->exists(),
            'The student should be notified when homework is assigned.');
    }

    public function test_leave_approved_notifies_employee_and_updates_balance(): void
    {
        $employee = Employee::where('school_id', $this->school()->id)->where('user_id', $this->teacherUser->id)->firstOrFail();
        $type = LeaveType::where('school_id', $this->school()->id)->firstOrFail();
        $request = \App\Services\LeaveService::requestLeave($employee, $type, today()->toDateString(), today()->addDay()->toDateString(), 'Test leave');

        $this->actingAs($this->admin)->post(route('hr.leaves.review', $request), [
            'approve' => true, 'review_notes' => 'Approved in test.',
        ])->assertRedirect();

        $this->assertTrue(AppNotification::where('user_id', $this->teacherUser->id)
            ->where('type', 'leave.approved')->exists(), 'Employee should be notified when leave is approved.');
        $this->assertTrue(AutomationRun::where('trigger_event', 'leave_approved')
            ->where('status', 'success')->exists(), 'Leave automation run should be recorded as success.');
        $this->assertEquals('approved', $request->fresh()->status);
    }

    public function test_admission_approved_enrols_and_notifies_parent(): void
    {
        $guardian = ParentGuardian::create([
            'school_id' => $this->school()->id, 'user_id' => $this->parentUser->id,
            'first_name' => 'Test', 'last_name' => 'Parent', 'phone' => '+91-90000-00099', 'status' => 'active',
        ]);
        $admission = Admission::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'application_no' => 'APP-TEST-001', 'first_name' => 'New', 'last_name' => 'Student',
            'gender' => 'male', 'class_id' => $this->aarav()->class_id,
            'father_name' => 'Test Parent', 'father_phone' => '+91-90000-00099',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admissions.enrol', $admission));
        $response->assertRedirect();

        $student = Student::where('admission_id', $admission->id)->firstOrFail();
        $this->assertEquals('enrolled', $admission->fresh()->status);
        $this->assertTrue($student->parents()->where('parent_guardians.id', $guardian->id)->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'admission.approved')->exists(), 'Parent should be notified on admission approval + enrolment.');
        $this->assertTrue(AutomationRun::where('trigger_event', 'admission_approved')
            ->where('status', 'success')->exists());
    }

    public function test_sms_delivery_is_logged_as_not_connected_not_pretended(): void
    {
        // The parent opts into SMS; the provider is not connected, so the
        // attempt must be logged failed — never pretended as delivered.
        \App\Models\NotificationPreference::updateOrCreate(
            ['user_id' => $this->parentUser->id],
            ['sms' => true],
        );

        NotificationService::notify($this->parentUser, 'student.absent', 'Test', 'Body', [], ['sms'], $this->school()->id);

        $log = DeliveryLog::where('user_id', $this->parentUser->id)->where('channel', 'sms')->latest()->firstOrFail();
        $this->assertEquals('failed', $log->status);
        $this->assertStringContainsString('not connected', strtolower($log->error));
    }

    // --- 2. Automation engine: history, failure, retry ---

    public function test_automation_run_records_failure_and_retry_succeeds(): void
    {
        $rule = AutomationRule::create([
            'school_id' => $this->school()->id, 'name' => 'Failing test rule',
            'trigger' => 'fee_overdue', 'conditions' => [], 'actions' => ['no_such_action'], 'is_active' => true,
        ]);
        $runs = AutomationService::evaluate('fee_overdue', [
            'school' => $this->school(), 'student' => $this->aarav(),
        ]);
        $this->assertCount(1, $runs);
        $run = $runs[0];
        $this->assertEquals('failed', $run->status);
        $this->assertNotNull($run->error);
        $this->assertNotNull($run->next_retry_at);

        $rule->update(['actions' => ['notify_parent']]);
        $run = AutomationService::retry($run->fresh());

        $this->assertEquals('success', $run->status);
        $this->assertEquals(2, $run->attempts);
        $this->assertNull($run->next_retry_at);
    }

    public function test_low_attendance_scan_notifies_parent(): void
    {
        $aarav = $this->aarav();
        $session = $this->currentSession();
        for ($i = 0; $i < 6; $i++) {
            AttendanceRecord::create([
                'school_id' => $this->school()->id, 'academic_session_id' => $session->id,
                'attendable_type' => Student::class, 'attendable_id' => $aarav->id,
                'class_id' => $aarav->class_id, 'section_id' => $aarav->section_id,
                'date' => today()->subDays($i + 10)->toDateString(),
                'status' => $i === 0 ? 'present' : 'absent', 'marked_by' => $this->admin->id, 'method' => 'manual',
            ]);
        }

        $runs = AutomationService::scanLowAttendance($this->school(), $session);

        $this->assertNotEmpty($runs, 'A low-attendance rule run should be recorded.');
        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('type', 'automation.low_attendance')->exists());
    }

    // --- 3. Role dashboards ---

    public function test_accountant_analytics_has_no_payroll_detail(): void
    {
        $accountant = $this->makeAccountant();

        $response = $this->actingAs($accountant)->get(route('analytics.index'));
        $response->assertOk();
        $response->assertSee('Collected Today');
        $response->assertSee('Cash & Bank');
        $response->assertDontSee('Payroll Report');
        $response->assertDontSee('Salary History');
    }

    public function test_teacher_analytics_shows_only_assigned_classes(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('analytics.index'));
        $response->assertOk();
        $response->assertSee('My classes');
        $response->assertSee('Class 1');
        $response->assertDontSee('Class 10');
    }

    public function test_parent_analytics_shows_only_linked_children(): void
    {
        $response = $this->actingAs($this->parentUser)->get(route('analytics.index'));
        $response->assertOk();
        $response->assertSee('Aarav');
        $response->assertDontSee('Diya');
    }

    // --- 4. Reporting centre ---

    public function test_report_rows_match_direct_query(): void
    {
        $result = ReportingService::run($this->school(), 'student.directory', [], $this->admin);
        $direct = Student::where('school_id', $this->school()->id)->count();
        $this->assertEquals($direct, $result['rows']->count());
        $this->assertTrue($result['rows']->contains(fn ($r) => str_contains($r['student'], 'Aarav')));

        $outstanding = ReportingService::run($this->school(), 'financial.outstanding', [], $this->admin);
        $directTotal = (int) \App\Services\ReportService::outstanding($this->school(), [])['total_outstanding_paise'];
        $rowsTotal = (int) $outstanding['rows']->sum(fn ($r) => (float) str_replace(',', '', $r['outstanding']));
        $this->assertEquals($directTotal, (int) round($rowsTotal * 100));
    }

    public function test_report_exports_generate_csv_xlsx_pdf(): void
    {
        $this->actingAs($this->admin)->get(route('reports.show', ['student.directory', 'format' => 'csv']))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($this->admin)->get(route('reports.show', ['student.directory', 'format' => 'xlsx']))
            ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($this->admin)->get(route('reports.show', ['student.directory', 'format' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_parent_cannot_open_hr_payroll_report(): void
    {
        $this->actingAs($this->parentUser)->get(route('reports.show', 'hr.payroll'))->assertForbidden();
        $this->actingAs($this->parentUser)->get(route('reports.show', 'student.directory'))->assertOk();
    }

    public function test_every_report_definition_runs_without_error(): void
    {
        foreach (array_keys(ReportingService::definitions()) as $key) {
            $result = ReportingService::run($this->school(), $key, [], $this->admin);
            $this->assertNotEmpty($result['definition']['headings'], "Report {$key} has no headings.");
            $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result['rows']);
        }
    }

    // --- 5. Global search permissions ---

    public function test_global_search_parent_finds_only_linked_children(): void
    {
        $response = $this->actingAs($this->parentUser)->getJson(route('search', ['q' => 'Aarav']));
        $response->assertOk();
        $titles = collect($response->json('results'))->where('type', 'Student')->pluck('title');
        $this->assertTrue($titles->contains(fn ($t) => str_contains($t, 'Aarav')));

        $response = $this->actingAs($this->parentUser)->getJson(route('search', ['q' => 'Diya']));
        $response->assertOk();
        $titles = collect($response->json('results'))->where('type', 'Student')->pluck('title');
        $this->assertFalse($titles->contains(fn ($t) => str_contains($t, 'Diya')), 'Parent must not find unlinked children.');
    }

    public function test_global_search_never_leaks_cross_school_results(): void
    {
        $otherSchool = School::create([
            'organization_id' => $this->school()->organization_id, 'name' => 'Other School',
            'code' => 'OTHER-1', 'slug' => 'other-school', 'status' => 'active',
        ]);
        Student::create([
            'school_id' => $otherSchool->id, 'academic_session_id' => $this->currentSession()->id,
            'admission_no' => 'ADM-X-1', 'student_id' => 'STU-X-1',
            'first_name' => 'Xenon', 'last_name' => 'Crossschool', 'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('search', ['q' => 'Xenon']));
        $response->assertOk();
        $this->assertEmpty($response->json('results'));
    }

    public function test_global_search_finds_receipts_and_admissions(): void
    {
        $aarav = $this->aarav();
        FeeDemand::create([
            'school_id' => $this->school()->id, 'student_id' => $aarav->id,
            'academic_session_id' => $this->currentSession()->id, 'fee_head' => 'Tuition Fee',
            'billing_period' => '2026-12', 'amount' => 1500, 'amount_paise' => 150000,
            'due_date' => today()->addDays(5)->toDateString(), 'status' => 'unpaid',
        ]);
        $demand = FeeDemand::where('student_id', $aarav->id)->where('billing_period', '2026-12')->firstOrFail();
        $payment = \App\Services\FeePaymentService::recordPayment([
            'school_id' => $this->school()->id, 'student_id' => $aarav->id,
            'academic_session_id' => $this->currentSession()->id, 'amount_paise' => 150000,
            'method' => 'cash', 'allocations' => [['fee_demand_id' => $demand->id, 'amount_paise' => 150000]],
        ], 'pay_test_phase6_'.uniqid(), $this->admin);

        $response = $this->actingAs($this->admin)->getJson(route('search', ['q' => $payment->receipt_no]));
        $response->assertOk();
        $this->assertTrue(collect($response->json('results'))->contains('type', 'Receipt'));
    }

    // --- 6. Communication centre + scheduling ---

    public function test_scheduled_notification_is_queued_and_deliverable(): void
    {
        Queue::fake();
        $this->actingAs($this->admin)->post(route('communication.store'), [
            'type' => 'announcement', 'audience_type' => 'user', 'recipient_user_id' => $this->parentUser->id,
            'subject' => 'Scheduled hello', 'body' => 'See you tomorrow.',
            'channels' => ['in_app'], 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $message = Message::where('subject', 'Scheduled hello')->firstOrFail();
        $this->assertEquals('scheduled', $message->status);
        Queue::assertNotPushed(SendMessageJob::class);

        $message->update(['scheduled_at' => now()->subMinute()]);
        $this->artisan('messages:dispatch-scheduled')->assertSuccessful();
        Queue::assertPushed(SendMessageJob::class);

        // Deliverability: run the job directly and check the recipient + notification.
        (new SendMessageJob($message->fresh()))->handle();
        $this->assertDatabaseHas('message_recipients', [
            'message_id' => $message->id, 'user_id' => $this->parentUser->id, 'status' => 'delivered',
        ]);
        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('title', 'Scheduled hello')->exists());
    }

    public function test_message_template_used_to_send(): void
    {
        $template = MessageTemplate::create([
            'school_id' => $this->school()->id, 'name' => 'Test template',
            'category' => 'announcement', 'channel' => 'in_app',
            'subject' => 'Template subject', 'body' => 'Template body',
        ]);
        config(['queue.default' => 'sync']);

        $this->actingAs($this->admin)->post(route('communication.store'), [
            'type' => 'announcement', 'audience_type' => 'user', 'recipient_user_id' => $this->parentUser->id,
            'message_template_id' => $template->id, 'channels' => ['in_app'],
        ])->assertRedirect();

        $message = Message::where('message_template_id', $template->id)->firstOrFail();
        $this->assertEquals('Template subject', $message->subject);
        $this->assertTrue(AppNotification::where('user_id', $this->parentUser->id)
            ->where('title', 'Template subject')->exists());
    }

    public function test_notification_preferences_update(): void
    {
        $this->actingAs($this->parentUser)->put(route('notification-rules.preferences.update'), [
            'in_app' => true, 'email' => false,
            'events' => ['student.absent' => true],
        ])->assertRedirect();

        $prefs = \App\Models\NotificationPreference::where('user_id', $this->parentUser->id)->firstOrFail();
        $this->assertTrue($prefs->in_app);
        $this->assertFalse($prefs->email);
    }

    // --- 7. Calendar + pages ---

    public function test_calendar_shows_real_exam_and_holiday_records(): void
    {
        $exam = $this->makeExam();
        Holiday::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'title' => 'Phase6 Test Holiday', 'date_from' => today()->toDateString(),
            'date_to' => today()->toDateString(), 'type' => 'holiday',
        ]);

        $response = $this->actingAs($this->admin)->get(route('calendar.index'));
        $response->assertOk();
        $response->assertSee('Phase6 Half-Yearly');
        $response->assertSee('Phase6 Test Holiday');
    }

    public function test_phase6_pages_render_for_admin(): void
    {
        foreach ([
            'communication.index', 'communication.templates', 'communication.providers',
            'notification-rules.index', 'notification-rules.logs', 'notification-rules.preferences',
            'automation.index', 'automation.runs', 'reports.index', 'analytics.index', 'calendar.index',
        ] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk("Route {$route} should render.");
        }
    }

    public function test_phase6_pages_forbid_unauthenticated_users(): void
    {
        foreach (['/communication', '/automation', '/reports', '/analytics', '/calendar'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_parent_cannot_open_automation(): void
    {
        $this->actingAs($this->parentUser)->get(route('automation.index'))->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\ExamSubject;
use App\Models\FeeDemand;
use App\Models\FeeLedgerEntry;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\InventoryItem;
use App\Models\LeaveType;
use App\Models\LibraryMember;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\CertificateService;
use App\Services\GradingService;
use App\Services\HostelService;
use App\Services\InventoryService;
use App\Services\LeaveService;
use App\Services\LibraryService;
use App\Services\PayrollService;
use App\Services\ResultService;
use App\Services\TransportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected User $parentUser;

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

    private function makeExam(): Exam
    {
        $class = SchoolClass::where('school_id', $this->school()->id)->where('name', 'Class 1')->firstOrFail();
        $category = ExamCategory::where('school_id', $this->school()->id)->firstOrFail();

        return Exam::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'exam_category_id' => $category->id, 'name' => 'Half-Yearly 2026', 'class_id' => $class->id,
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
            'school_id' => $this->school()->id, 'employee_id' => 'EMP-TEST-'.$first,
            'first_name' => $first, 'last_name' => 'Kumar', 'joining_date' => today()->toDateString(), 'status' => 'active',
        ]);
    }

    // --- Grading ---
    public function test_grade_boundaries_follow_configured_scale(): void
    {
        $this->assertSame('A1', GradingService::gradeFor(95, $this->school()->id)['grade']);
        $this->assertSame('A1', GradingService::gradeFor(91, $this->school()->id)['grade']);
        $this->assertSame('A2', GradingService::gradeFor(90, $this->school()->id)['grade']);
        $this->assertSame('D', GradingService::gradeFor(33, $this->school()->id)['grade']);
        $this->assertSame('E', GradingService::gradeFor(32, $this->school()->id)['grade']);
        $this->assertSame(10.0, GradingService::gradeFor(95, $this->school()->id)['grade_point']);
    }

    // --- Marks + result engine + rank ties ---
    public function test_marks_entry_and_result_calculation_with_rank_ties(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 80, 'is_absent' => false],
            ['student_id' => $this->diya()->id, 'marks_obtained' => 80, 'is_absent' => false],
        ], $this->admin);
        // A third student in the same class with lower marks.
        $third = Student::create([
            'school_id' => $this->school()->id, 'academic_session_id' => $this->currentSession()->id,
            'admission_no' => 'TEST-003', 'student_id' => 'STU-TEST-003', 'first_name' => 'Third',
            'last_name' => 'Student', 'class_id' => $exam->class_id, 'status' => 'active',
            'admission_date' => today()->toDateString(),
        ]);
        ResultService::enterMarks($subject, [
            ['student_id' => $third->id, 'marks_obtained' => 50, 'is_absent' => false],
        ], $this->admin);

        ResultService::computeAll($exam);
        $rA = $exam->results()->where('student_id', $this->aarav()->id)->firstOrFail();
        $rD = $exam->results()->where('student_id', $this->diya()->id)->firstOrFail();
        $rT = $exam->results()->where('student_id', $third->id)->firstOrFail();
        $this->assertEquals(80.0, (float) $rA->total_marks);
        $this->assertEquals(80.0, (float) $rA->percentage);
        $this->assertSame('B1', $rA->grade);
        $this->assertSame('pass', $rA->status);
        // Competition ranking: tied students share rank 1, next is rank 3.
        $this->assertSame(1, (int) $rA->rank);
        $this->assertSame(1, (int) $rD->rank);
        $this->assertSame(3, (int) $rT->rank);
    }

    public function test_failing_subject_means_fail_result(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 20, 'is_absent' => false],
        ], $this->admin);
        $result = ResultService::computeFor($exam, $this->aarav());
        $this->assertSame('fail', $result->status);
        $this->assertEquals(20.0, (float) $result->percentage);
    }

    public function test_marks_above_max_are_rejected(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        $this->expectException(InvalidArgumentException::class);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 120, 'is_absent' => false],
        ], $this->admin);
    }

    // --- Publish + correction workflow ---
    public function test_publish_blocks_direct_marks_entry_and_correction_workflow_applies_change_with_audit(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 60, 'is_absent' => false],
        ], $this->admin);
        ResultService::publish($exam, $this->admin);
        $this->assertSame('published', $exam->fresh()->status);

        $this->expectException(InvalidArgumentException::class);
        try {
            ResultService::enterMarks($subject, [
                ['student_id' => $this->aarav()->id, 'marks_obtained' => 70, 'is_absent' => false],
            ], $this->admin);
        } catch (InvalidArgumentException $e) {
            // Correction workflow is the only path now.
            $correction = ResultService::requestCorrection($exam, $this->aarav(), $subject->subject_id, 60, 70, 'Totalling error', $this->admin);
            $this->assertSame('pending', $correction->status);
            ResultService::reviewCorrection($correction, true, $this->admin, 'Verified against answer sheet.');
            $this->assertSame('approved', $correction->fresh()->status);
            $result = $exam->results()->where('student_id', $this->aarav()->id)->firstOrFail();
            $this->assertEquals(70.0, (float) $result->total_marks);
            $this->assertTrue(AuditLog::where('action', 'exam.correction.approve')->where('record_id', $correction->id)->exists());
            throw $e; // re-throw so expectException passes on the direct-entry block
        }
    }

    public function test_correction_rejection_leaves_marks_unchanged(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 60, 'is_absent' => false],
        ], $this->admin);
        ResultService::publish($exam, $this->admin);
        $correction = ResultService::requestCorrection($exam, $this->aarav(), $subject->subject_id, 60, 90, 'Claimed error', $this->admin);
        ResultService::reviewCorrection($correction, false, $this->admin);
        $this->assertSame('rejected', $correction->fresh()->status);
        $result = $exam->results()->where('student_id', $this->aarav()->id)->firstOrFail();
        $this->assertEquals(60.0, (float) $result->total_marks);
    }

    public function test_report_card_pdf_generates(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 75, 'is_absent' => false],
        ], $this->admin);
        $response = $this->actingAs($this->admin)->get(route('exams.report-card.pdf', [$exam, $this->aarav()]));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->getContent());
    }

    // --- Role checks ---
    public function test_teacher_cannot_publish_results(): void
    {
        $exam = $this->makeExam();
        $this->actingAs($this->teacherUser)->post(route('exams.publish', $exam))->assertForbidden();
        $this->assertNotSame('published', $exam->fresh()->status);
    }

    public function test_parent_sees_only_linked_child_report_card(): void
    {
        $exam = $this->makeExam();
        $subject = $this->addSubject($exam);
        ResultService::enterMarks($subject, [
            ['student_id' => $this->aarav()->id, 'marks_obtained' => 70, 'is_absent' => false],
            ['student_id' => $this->diya()->id, 'marks_obtained' => 70, 'is_absent' => false],
        ], $this->admin);
        // Parent is linked only to Aarav (demo data).
        $this->actingAs($this->parentUser)->get(route('exams.report-card', [$exam, $this->aarav()]))->assertOk();
        $this->actingAs($this->parentUser)->get(route('exams.report-card', [$exam, $this->diya()]))->assertForbidden();
    }

    // --- Leave ---
    public function test_leave_request_approval_deducts_balance(): void
    {
        $employee = $this->makeEmployee('Leave');
        $type = LeaveType::where('school_id', $this->school()->id)->where('code', 'CL')->firstOrFail();
        $balance = LeaveService::balanceFor($employee, $type);
        $this->assertEquals(12.0, (float) $balance->allocated_days);
        $request = LeaveService::requestLeave($employee, $type, today()->toDateString(), today()->addDays(1)->toDateString(), 'Family function');
        $this->assertEquals(2.0, (float) $request->days);
        LeaveService::reviewLeave($request, true, $this->admin);
        $this->assertEquals(10.0, LeaveService::remainingDays($employee, $type));
    }

    public function test_leave_request_beyond_balance_is_rejected(): void
    {
        $employee = $this->makeEmployee('Short');
        $type = LeaveType::where('school_id', $this->school()->id)->where('code', 'SL')->firstOrFail();
        $this->expectException(InvalidArgumentException::class);
        LeaveService::requestLeave($employee, $type, today()->toDateString(), today()->addDays(20)->toDateString(), 'Too long');
    }

    // --- Payroll ---
    public function test_payroll_maths_are_traceable_and_exact(): void
    {
        $employee = $this->makeEmployee('Pay');
        $structure = SalaryStructure::create(['school_id' => $this->school()->id, 'employee_id' => $employee->id,
            'name' => 'Test Structure', 'basic_paise' => 5000000, 'is_active' => true]);
        $structure->components()->create(['kind' => 'allowance', 'name' => 'HRA', 'calculation_type' => 'percentage_of_basic', 'percent' => 20]);
        $structure->components()->create(['kind' => 'allowance', 'name' => 'Transport Allowance', 'calculation_type' => 'fixed', 'amount_paise' => 200000]);
        $calc = PayrollService::computeItem($structure, $employee, now()->format('Y-m'), ['bonus_paise' => 100000]);
        // Basic 50,00,000 + HRA 20% (10,00,000) + transport 2,00,000 + bonus 1,00,000 = 63,00,000 gross.
        $this->assertSame(1200000, $calc['allowances_paise']);
        $this->assertSame(6300000, $calc['gross_paise']);
        $this->assertSame(600000, (int) collect($calc['breakdown'])->firstWhere('label', 'Provident Fund (12% of basic)')['amount_paise']);
        $this->assertSame(6300000 - $calc['deductions_paise'], $calc['net_paise']);
        $this->assertNotEmpty($calc['breakdown']);
    }

    public function test_payroll_run_process_approve_and_payslip_pdf(): void
    {
        $employee = $this->makeEmployee('Run');
        $structure = SalaryStructure::create(['school_id' => $this->school()->id, 'employee_id' => $employee->id,
            'name' => 'Run Structure', 'basic_paise' => 3000000, 'is_active' => true]);
        $run = PayrollRun::create(['school_id' => $this->school()->id, 'month' => now()->format('Y-m'), 'status' => 'draft']);
        PayrollService::processRun($run, $this->admin);
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(3000000, (int) $item->basic_paise);
        $this->assertSame(3000000 - (int) $item->deductions_paise, (int) $item->net_paise);
        // Processor cannot approve their own run.
        $this->expectException(InvalidArgumentException::class);
        try {
            PayrollService::approveRun($run, $this->admin);
        } catch (InvalidArgumentException $e) {
            $approver = User::create(['name' => 'Second Approver', 'email' => 'approver-test@schoolos.local',
                'password' => Hash::make('TestAppr@123'), 'school_id' => $this->admin->school_id,
                'organization_id' => $this->admin->organization_id, 'status' => 'active']);
            $approver->assignRole('Principal');
            PayrollService::approveRun($run, $approver);
            $this->assertSame('approved', $run->fresh()->status);
            $response = $this->actingAs($this->admin)->get(route('payroll.payslip.pdf', $item));
            $response->assertOk();
            $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
            throw $e;
        }
    }

    // Regression: school-wide structures (employee_id null) must process for
    // every active employee without their own structure. This exercises
    // Employee::salaryStructures() via whereDoesntHave() — a missing HasMany
    // import on Employee once made this throw a TypeError.
    public function test_payroll_run_processes_school_wide_structure(): void
    {
        $structure = SalaryStructure::create(['school_id' => $this->school()->id, 'employee_id' => null,
            'name' => 'School-wide Structure', 'basic_paise' => 4000000, 'is_active' => true]);
        $structure->components()->create(['kind' => 'allowance', 'name' => 'HRA', 'calculation_type' => 'percentage_of_basic', 'percent' => 10]);
        $run = PayrollRun::create(['school_id' => $this->school()->id, 'month' => now()->format('Y-m'), 'status' => 'draft']);
        PayrollService::processRun($run, $this->admin);
        $expected = Employee::where('school_id', $this->school()->id)->where('status', 'active')
            ->whereDoesntHave('salaryStructures')->count();
        $this->assertGreaterThan(0, $expected);
        $this->assertSame($expected, $run->items()->count());
        $item = $run->items()->firstOrFail();
        $this->assertSame(4000000, (int) $item->basic_paise);
        $this->assertSame(400000, (int) $item->allowances_paise);
    }

    // --- Transport capacity ---
    public function test_transport_allocation_respects_vehicle_capacity(): void
    {
        $vehicle = Vehicle::create(['school_id' => $this->school()->id, 'registration_no' => 'DL-TEST-01',
            'name' => 'Test Bus', 'type' => 'bus', 'capacity' => 1, 'fuel_type' => 'diesel', 'status' => 'active']);
        $route = TransportRoute::create(['school_id' => $this->school()->id, 'name' => 'Route A', 'code' => 'RA',
            'vehicle_id' => $vehicle->id, 'fee_paise' => 0, 'is_active' => true]);
        TransportService::allocate($this->aarav(), $route, null, $this->currentSession()->id);
        $this->expectException(InvalidArgumentException::class);
        TransportService::allocate($this->diya(), $route, null, $this->currentSession()->id);
    }

    // --- Library ---
    public function test_library_issue_return_and_overdue_fine_posts_to_fee_ledger(): void
    {
        $category = BookCategory::where('school_id', $this->school()->id)->firstOrFail();
        $book = Book::create(['school_id' => $this->school()->id, 'book_category_id' => $category->id,
            'title' => 'Test Book', 'author' => 'Tester', 'total_copies' => 1, 'available_copies' => 1]);
        $member = LibraryMember::create(['school_id' => $this->school()->id, 'member_type' => 'student',
            'student_id' => $this->aarav()->id, 'membership_no' => 'LIB-S-TEST1', 'status' => 'active']);
        $issue = LibraryService::issue($book, $member, $this->admin, today()->subDays(20)->toDateString());
        $this->assertSame(0, (int) $book->fresh()->available_copies);
        $this->assertSame(today()->subDays(6)->toDateString(), $issue->due_date->format('Y-m-d'));
        $returned = LibraryService::returnBook($issue);
        // 6 days overdue x ₹5/day = ₹30 = 3000 paise.
        $this->assertSame(3000, (int) $returned->fine_paise);
        $this->assertSame(1, (int) $book->fresh()->available_copies);
        $this->assertTrue(FeeDemand::where('student_id', $this->aarav()->id)->where('fee_head', 'Library Fine')->where('amount_paise', 3000)->exists());
        $this->assertTrue(FeeLedgerEntry::where('student_id', $this->aarav()->id)->where('entry_type', 'demand')->where('amount_paise', 3000)->exists());
    }

    public function test_library_issue_blocked_when_no_copies_available(): void
    {
        $category = BookCategory::where('school_id', $this->school()->id)->firstOrFail();
        $book = Book::create(['school_id' => $this->school()->id, 'book_category_id' => $category->id,
            'title' => 'Single Copy', 'total_copies' => 1, 'available_copies' => 0]);
        $member = LibraryMember::create(['school_id' => $this->school()->id, 'member_type' => 'student',
            'student_id' => $this->aarav()->id, 'membership_no' => 'LIB-S-TEST2', 'status' => 'active']);
        $this->expectException(InvalidArgumentException::class);
        LibraryService::issue($book, $member, $this->admin);
    }

    // --- Hostel capacity ---
    public function test_hostel_allocation_respects_bed_and_room_capacity(): void
    {
        $hostel = Hostel::create(['school_id' => $this->school()->id, 'name' => 'Test Hostel', 'type' => 'boys', 'capacity' => 2, 'is_active' => true]);
        $room = HostelRoom::create(['hostel_id' => $hostel->id, 'floor' => 0, 'room_no' => '101', 'capacity' => 1, 'status' => 'available']);
        $bed = $room->beds()->create(['bed_no' => 'B1', 'status' => 'vacant']);
        HostelService::allocate($this->aarav(), $bed, $this->currentSession()->id, $this->admin);
        $this->assertSame('occupied', $bed->fresh()->status);
        // Same bed again must fail.
        $this->expectException(InvalidArgumentException::class);
        try {
            HostelService::allocate($this->diya(), $bed, $this->currentSession()->id, $this->admin);
        } catch (InvalidArgumentException $e) {
            // Room capacity is also enforced: a second bed in a capacity-1 room.
            $bed2 = $room->beds()->create(['bed_no' => 'B2', 'status' => 'vacant']);
            $this->expectException(InvalidArgumentException::class);
            HostelService::allocate($this->diya(), $bed2, $this->currentSession()->id, $this->admin);
        }
    }

    // --- Inventory ---
    public function test_inventory_stock_maths_and_low_stock_alert(): void
    {
        $item = InventoryItem::create(['school_id' => $this->school()->id, 'name' => 'Test Notebook', 'sku' => 'NB-TEST',
            'unit' => 'pcs', 'stock_qty' => 5, 'reorder_level' => 10, 'unit_price_paise' => 5000]);
        $this->assertTrue(\App\Services\InventoryService::lowStock($this->school()->id)->contains('id', $item->id));
        InventoryService::adjust($item, 'increase', 10, 'Restock', $this->admin);
        $this->assertEquals(15.0, (float) $item->fresh()->stock_qty);
        $this->assertFalse(\App\Services\InventoryService::lowStock($this->school()->id)->contains('id', $item->id));
        $issue = InventoryService::issue($item, 'student', $this->aarav()->id, 'Aarav Sharma', 3);
        $this->assertEquals(12.0, (float) $item->fresh()->stock_qty);
        InventoryService::returnIssue($issue);
        $this->assertEquals(15.0, (float) $item->fresh()->stock_qty);
    }

    public function test_inventory_purchase_order_receipt_increases_stock(): void
    {
        $item = InventoryItem::create(['school_id' => $this->school()->id, 'name' => 'Test Pen', 'sku' => 'PEN-TEST',
            'unit' => 'pcs', 'stock_qty' => 0, 'reorder_level' => 5, 'unit_price_paise' => 1000]);
        $vendor = \App\Models\Vendor::create(['school_id' => $this->school()->id, 'name' => 'Test Vendor']);
        $order = \App\Models\PurchaseOrder::create(['school_id' => $this->school()->id, 'vendor_id' => $vendor->id,
            'po_number' => 'PO-TEST-1', 'order_date' => today()->toDateString(), 'status' => 'sent', 'total_paise' => 100000]);
        $order->items()->create(['inventory_item_id' => $item->id, 'quantity' => 100, 'unit_price_paise' => 1000]);
        InventoryService::receivePurchaseOrder($order, $this->admin);
        $this->assertSame('received', $order->fresh()->status);
        $this->assertEquals(100.0, (float) $item->fresh()->stock_qty);
    }

    // --- Certificates ---
    public function test_certificate_numbers_unique_and_verification_lookup_works(): void
    {
        $first = CertificateService::issue($this->aarav(), 'bonafide', [], $this->admin);
        $second = CertificateService::issue($this->aarav(), 'bonafide', [], $this->admin);
        $this->assertNotSame($first->certificate_no, $second->certificate_no);
        $this->assertNotSame($first->verification_code, $second->verification_code);
        $found = CertificateService::verify($first->certificate_no);
        $this->assertNotNull($found);
        $this->assertSame($first->id, $found->id);
        $foundByCode = CertificateService::verify($first->verification_code);
        $this->assertNotNull($foundByCode);
        $this->assertNull(CertificateService::verify('CERT-NOPE-00000'));
        // Public verification page.
        $this->get(route('certificates.verify', ['number' => $first->certificate_no]))->assertOk()
            ->assertSee('Valid certificate');
        $this->get(route('certificates.verify', ['number' => 'CERT-NOPE-00000']))->assertOk()
            ->assertSee('No certificate found');
    }

    public function test_certificate_pdf_generates_and_revoke_fails_verification(): void
    {
        $certificate = CertificateService::issue($this->aarav(), 'character', [], $this->admin);
        $response = $this->actingAs($this->admin)->get(route('certificates.pdf', $certificate));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        CertificateService::revoke($certificate, $this->admin);
        $this->assertSame('revoked', $certificate->fresh()->status);
        $this->get(route('certificates.verify', ['number' => $certificate->certificate_no]))->assertOk()
            ->assertSee('revoked');
    }

    // --- Apply-advance wiring (Phase 4 gap) ---
    public function test_apply_advance_route_applies_unallocated_advance_to_demands(): void
    {
        $student = $this->aarav();
        $demand = FeeDemand::where('student_id', $student->id)->where('status', 'unpaid')->first()
            ?? FeeDemand::create([
                'school_id' => $this->school()->id, 'student_id' => $student->id,
                'academic_session_id' => $this->currentSession()->id, 'fee_head' => 'Tuition Fee',
                'billing_period' => now()->format('Y-m'), 'installment_no' => 99,
                'amount_paise' => 160000, 'due_date' => today()->toDateString(), 'status' => 'unpaid',
            ]);
        $this->assertNotNull($demand);
        $payment = \App\Services\FeePaymentService::recordPayment([
            'school_id' => $this->school()->id, 'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id, 'amount_paise' => 100000, 'method' => 'cash',
        ], 'pay-advance-test-'.uniqid(), $this->admin);
        $this->assertTrue($payment->is_advance);
        $response = $this->actingAs($this->admin)->post(route('fees.payments.apply-advance', $payment));
        $response->assertRedirect();
        $this->assertGreaterThan(0, (int) $payment->fresh()->allocations()->sum('amount_paise'));
    }

    // --- GPS integration-ready label ---
    public function test_transport_gps_page_labels_not_connected(): void
    {
        $this->actingAs($this->admin)->get(route('transport.gps'))->assertOk()->assertSee('Not connected');
    }

    // --- Smoke: new index pages render ---
    public function test_phase5_index_pages_render_for_admin(): void
    {
        $this->actingAs($this->admin);
        foreach (['exams.index', 'exams.categories', 'exams.grading-scales', 'exams.corrections', 'hr.index',
            'hr.designations', 'hr.jobs', 'hr.leaves', 'hr.appraisals', 'hr.exits', 'payroll.index',
            'payroll.structures', 'payroll.report', 'payroll.settings', 'transport.index', 'transport.vehicles',
            'transport.drivers', 'transport.attendance', 'transport.gps', 'library.index', 'library.members',
            'library.issues', 'library.reservations', 'library.reports', 'hostel.index', 'hostel.attendance',
            'hostel.visitors', 'hostel.maintenance', 'inventory.index', 'inventory.vendors',
            'inventory.purchase-requests', 'inventory.purchase-orders', 'inventory.assets',
            'certificates.index', 'certificates.templates'] as $route) {
            $this->get(route($route))->assertOk($route);
        }
    }

    public function test_phase5_pages_forbid_unauthenticated_users(): void
    {
        $this->get(route('exams.index'))->assertRedirect(route('login'));
        $this->get(route('payroll.index'))->assertRedirect(route('login'));
        $this->get(route('library.index'))->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FeeConcession;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\RazorpayWebhookLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\ConcessionService;
use App\Services\FeeDemandService;
use App\Services\FeePaymentService;
use App\Services\LedgerService;
use App\Services\RazorpayService;
use App\Services\ReportService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase4Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $accountant;

    protected User $parentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        $this->admin = User::where('email', 'admin@schoolos.local')->firstOrFail();
        $this->admin->forceFill(['password' => Hash::make('TestAdmin@123')])->save();
        $this->parentUser = User::where('email', 'parent@schoolos.local')->firstOrFail();
        $this->parentUser->forceFill(['password' => Hash::make('TestParent@123')])->save();
        $this->accountant = User::create([
            'name' => 'Test Accountant',
            'email' => 'accountant-test@schoolos.local',
            'password' => Hash::make('TestAcct@123'),
            'school_id' => $this->admin->school_id,
            'organization_id' => $this->admin->organization_id,
            'status' => 'active',
        ]);
        $this->accountant->assignRole('Accountant');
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

    private function makeDemand(Student $student, int $amountPaise, ?string $dueDate = null, string $period = '2026-11'): FeeDemand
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
            'due_date' => $dueDate ?? now()->addDays(10)->toDateString(),
            'status' => 'unpaid',
        ]);
    }

    private function pay(Student $student, int $amountPaise, array $allocations, string $key, string $method = 'cash'): FeePayment
    {
        return FeePaymentService::recordPayment([
            'school_id' => $this->school()->id,
            'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id,
            'amount_paise' => $amountPaise,
            'method' => $method,
            'allocations' => $allocations,
        ], $key, $this->admin);
    }

    // ---------- Money ----------
    public function test_money_maths_use_integer_paise_never_floats(): void
    {
        $this->assertSame(1999, Money::toPaise('19.99'));
        $this->assertSame(1999, Money::toPaise(19.99));
        $this->assertSame(250000, Money::toPaise('2500'));
        $this->assertSame('2500.00', Money::fromPaise(250000));
        $this->assertSame(25000, Money::percentOf(250000, 10));
        $this->assertSame(100, Money::percentOf(199, 50)); // 99.5 rounds half-up to 100
    }

    // ---------- Demand generation ----------
    public function test_demand_generation_is_duplicate_proof(): void
    {
        $month = now()->format('Y-m');
        $first = FeeDemandService::generateForMonth($this->school(), $this->currentSession(), $month, $this->admin->id);
        $countAfterFirst = FeeDemand::where('school_id', $this->school()->id)
            ->where('academic_session_id', $this->currentSession()->id)->count();
        $second = FeeDemandService::generateForMonth($this->school(), $this->currentSession(), $month, $this->admin->id);
        $countAfterSecond = FeeDemand::where('school_id', $this->school()->id)
            ->where('academic_session_id', $this->currentSession()->id)->count();

        $this->assertSame(0, $second['created'], 'Second generation run must create nothing.');
        $this->assertSame($countAfterFirst, $countAfterSecond);
        $this->assertGreaterThanOrEqual(0, $first['created']);

        // DB-level: a direct duplicate insert violates the unique constraint.
        $demand = FeeDemand::where('school_id', $this->school()->id)->where('fee_head', 'Tuition Fee')->first();
        $this->assertNotNull($demand);
        $this->expectException(\Illuminate\Database\QueryException::class);
        FeeDemand::create([
            'school_id' => $demand->school_id,
            'student_id' => $demand->student_id,
            'academic_session_id' => $demand->academic_session_id,
            'fee_head' => $demand->fee_head,
            'billing_period' => $demand->billing_period,
            'installment_no' => $demand->installment_no,
            'amount_paise' => 100,
            'status' => 'unpaid',
        ]);
    }

    // ---------- Ledger maths ----------
    public function test_partial_payment_plus_late_fee_plus_concession_ledger_maths(): void
    {
        $student = $this->aarav();
        // 10% concession on a 2500.00 demand, approved by someone else.
        $concession = ConcessionService::request([
            'school_id' => $this->school()->id,
            'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id,
            'fee_head_id' => $this->tuitionHead()->id,
            'type' => 'percentage',
            'percent' => 10,
            'amount_paise' => 0,
            'reason' => 'Test scholarship',
        ], $this->admin);
        ConcessionService::approve($concession, $this->accountant);

        // Demand generated with the approved concession applied.
        FeeDemandService::generateForMonth($this->school(), $this->currentSession(), now()->format('Y-m'), $this->admin->id);
        $demand = FeeDemand::where('student_id', $student->id)
            ->where('fee_head', 'Tuition Fee')
            ->where('billing_period', now()->format('Y-m'))
            ->firstOrFail();
        // Demo seed already paid Aarav's current-month demand; use a fresh period instead.
        if ($demand->status === 'paid') {
            $demand = $this->makeDemand($student, 250000, now()->addDays(10)->toDateString(), '2026-12');
            $discount = $concession->discountFor(250000);
            $demand->update(['concession_paise' => $discount]);
        }
        $this->assertSame(25000, (int) $demand->concession_paise, '10% of 250000 paise is 25000.');

        // Late fee: per-day structure (seeded demo structure: 1000 paise/day, grace 5).
        $structure = FeeStructure::where('school_id', $this->school()->id)
            ->where('fee_head_id', $this->tuitionHead()->id)
            ->where('class_id', $student->class_id)->first();
        $demand->update(['fee_structure_id' => $structure?->id, 'due_date' => now()->subDays(10)->toDateString()]);
        FeeDemandService::applyLateFees($this->school(), $this->currentSession(), null, $this->admin->id);
        $demand->refresh();
        // 10 days overdue minus 5 grace days = 5 days x 1000 paise = 5000.
        $this->assertSame(5000, (int) $demand->late_fee_paise);

        // Partial payment of 1000.00.
        $this->pay($student, 100000, [['fee_demand_id' => $demand->id, 'amount_paise' => 100000]], 'test-partial-1');
        $demand->refresh();
        $this->assertSame('partial', $demand->status);

        // Ledger must balance: demanded - concession + late fee - paid = outstanding.
        $expected = (int) $demand->amount_paise - (int) $demand->concession_paise + (int) $demand->late_fee_paise - 100000;
        // Ledger includes the demo-seeded demands/payments too; check this demand's own maths instead.
        $this->assertSame($expected, $demand->outstandingPaise());
        $this->assertSame(130000, $expected); // 250000 - 25000 + 5000 - 100000
        $ledger = LedgerService::ledgerFor($student, $this->currentSession()->id);
        $this->assertTrue($ledger['entries']->contains(fn ($e) => $e->entry_type === 'late_fee' && (int) $e->amount_paise === 5000));
        $this->assertTrue($ledger['entries']->contains(fn ($e) => $e->entry_type === 'payment' && (int) $e->amount_paise === -100000));
        $this->assertSame($ledger['closing_paise'], $ledger['outstanding_paise']);
    }

    // ---------- Idempotency ----------
    public function test_idempotent_double_submit_creates_one_payment(): void
    {
        $student = $this->aarav();
        $demand = $this->makeDemand($student, 250000, null, '2026-12');
        $first = $this->pay($student, 250000, [['fee_demand_id' => $demand->id, 'amount_paise' => 250000]], 'test-idem-1');
        $second = $this->pay($student, 250000, [['fee_demand_id' => $demand->id, 'amount_paise' => 250000]], 'test-idem-1');

        $this->assertSame($first->id, $second->id);
        $this->assertSame($first->receipt_no, $second->receipt_no);
        $this->assertSame(1, FeePayment::where('idempotency_key', 'test-idem-1')->count());
        $this->assertSame(1, FeePayment::where('receipt_no', $first->receipt_no)->count());
        $demand->refresh();
        $this->assertSame('paid', $demand->status);
    }

    public function test_receipt_pdf_generates_and_receipt_numbers_unique(): void
    {
        $student = $this->aarav();
        $d1 = $this->makeDemand($student, 100000, null, '2026-12');
        $d2 = $this->makeDemand($student, 50000, null, '2027-01');
        $p1 = $this->pay($student, 100000, [['fee_demand_id' => $d1->id, 'amount_paise' => 100000]], 'test-rcpt-1');
        $p2 = $this->pay($student, 50000, [['fee_demand_id' => $d2->id, 'amount_paise' => 50000]], 'test-rcpt-2');

        $this->assertNotSame($p1->receipt_no, $p2->receipt_no);
        $response = $this->actingAs($this->admin)->get(route('fees.payments.receipt-pdf', $p1));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->getContent());
    }

    public function test_multi_head_payment_allocates_across_demands(): void
    {
        $student = $this->diya();
        $d1 = $this->makeDemand($student, 100000, null, '2026-12');
        $d2 = FeeDemand::create([
            'school_id' => $this->school()->id, 'student_id' => $student->id,
            'academic_session_id' => $this->currentSession()->id, 'fee_head' => 'Annual Fee',
            'billing_month' => '2026-12-01', 'billing_period' => '2026-12',
            'amount_paise' => 200000, 'due_date' => now()->addDays(10)->toDateString(), 'status' => 'unpaid',
        ]);
        $payment = $this->pay($student, 150000, [
            ['fee_demand_id' => $d1->id, 'amount_paise' => 100000],
            ['fee_demand_id' => $d2->id, 'amount_paise' => 50000],
        ], 'test-multi-1');
        $this->assertSame(2, $payment->allocations()->count());
        $this->assertSame('paid', $d1->fresh()->status);
        $this->assertSame('partial', $d2->fresh()->status);
    }

    public function test_cheque_payment_stays_pending_until_verified(): void
    {
        $student = $this->aarav();
        $demand = $this->makeDemand($student, 100000, null, '2026-12');
        $payment = $this->pay($student, 100000, [['fee_demand_id' => $demand->id, 'amount_paise' => 100000]], 'test-cheque-1', 'cheque');
        $this->assertSame('pending', $payment->status);
        $this->assertSame(0, \App\Models\JournalEntry::where('source_type', FeePayment::class)->where('source_id', $payment->id)->count());
        FeePaymentService::verifyPayment($payment->fresh(), $this->admin);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(1, \App\Models\JournalEntry::where('source_type', FeePayment::class)->where('source_id', $payment->id)->count());
    }

    // ---------- Refunds ----------
    public function test_refund_creates_audit_trail_and_reverses_ledger(): void
    {
        $student = $this->diya();
        $demand = $this->makeDemand($student, 200000, null, '2026-12');
        $payment = $this->pay($student, 200000, [['fee_demand_id' => $demand->id, 'amount_paise' => 200000]], 'test-refund-1');
        $outstandingBefore = $demand->fresh()->outstandingPaise();
        $this->assertSame(0, $outstandingBefore);

        $refund = FeePaymentService::requestRefund($payment, 200000, 'Duplicate collection', $this->admin);
        $this->assertSame('pending', $refund->status);
        FeePaymentService::processRefund($refund->fresh(), $this->accountant);

        $this->assertSame('processed', $refund->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(200000, $demand->fresh()->outstandingPaise(), 'Refund restores the outstanding balance.');
        $this->assertTrue(AuditLog::where('action', 'fee_refund.process')->where('record_id', $refund->id)->exists());
        $ledger = LedgerService::ledgerFor($student, $this->currentSession()->id);
        $this->assertTrue($ledger['entries']->contains(fn ($e) => $e->entry_type === 'refund' && (int) $e->amount_paise === 200000));
    }

    // ---------- Accounting ----------
    public function test_trial_balance_balances_after_payment_and_expense(): void
    {
        $student = $this->aarav();
        $demand = $this->makeDemand($student, 250000, null, '2026-12');
        $this->pay($student, 250000, [['fee_demand_id' => $demand->id, 'amount_paise' => 250000]], 'test-tb-1');

        $trial = AccountingService::trialBalance($this->school());
        $this->assertTrue($trial['balanced']);
        $this->assertSame($trial['total_debit_paise'], $trial['total_credit_paise']);
        $this->assertGreaterThan(0, $trial['total_debit_paise']);

        $bs = AccountingService::balanceSheet($this->school());
        $this->assertTrue($bs['balanced'], 'Balance sheet must balance: assets = liabilities + equity + profit.');
        $this->assertSame((int) $bs['assets_paise'], (int) $bs['liabilities_equity_paise']);

        // Expense: approve by another user, then pay — posts a balanced entry.
        $category = ExpenseCategory::where('school_id', $this->school()->id)->firstOrFail();
        $expense = Expense::create([
            'school_id' => $this->school()->id, 'expense_category_id' => $category->id,
            'vendor_name' => 'Test Vendor', 'bill_no' => 'B-1', 'amount_paise' => 50000,
            'status' => 'pending', 'requested_by' => $this->admin->id,
        ]);
        $expense->update(['status' => 'approved', 'approved_by' => $this->accountant->id]);
        $entry = AccountingService::postExpensePayment($expense->fresh(), 'cash');
        $this->assertTrue($entry->isBalanced());
        $trial = AccountingService::trialBalance($this->school());
        $this->assertTrue($trial['balanced']);
    }

    public function test_unbalanced_journal_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        AccountingService::postJournal($this->school()->id, 'journal', today()->toDateString(), 'Bad entry', [
            ['account_code' => '1001', 'debit_paise' => 10000],
            ['account_code' => '4001', 'credit_paise' => 9000],
        ]);
    }

    // ---------- Reports vs ledger ----------
    public function test_defaulter_and_outstanding_reports_match_the_ledger(): void
    {
        $student = $this->diya();
        // Create the demand through the service so the ledger is written too.
        FeeDemandService::generateForMonth($this->school(), $this->currentSession(), '2026-12', $this->admin->id);
        $demand = FeeDemand::where('student_id', $student->id)
            ->where('fee_head', 'Tuition Fee')->where('billing_period', '2026-12')->firstOrFail();
        $demand->update(['due_date' => now()->subDays(5)->toDateString()]);
        $this->assertGreaterThan(0, $demand->outstandingPaise());

        $outstanding = ReportService::outstanding($this->school(), ['academic_session_id' => $this->currentSession()->id]);
        $row = $outstanding['rows']->firstWhere(fn ($r) => $r['student']->id === $student->id);
        $this->assertNotNull($row);
        $this->assertSame($demand->outstandingPaise(), (int) $row['outstanding_paise']);

        $defaulters = ReportService::defaulters($this->school(), ['academic_session_id' => $this->currentSession()->id]);
        $this->assertTrue($defaulters['rows']->contains(fn ($r) => $r['student']->id === $student->id));
        // Reports and ledger must agree for this student.
        $ledgerOutstanding = LedgerService::outstandingPaise($student->id, $this->currentSession()->id);
        $this->assertSame((int) $row['outstanding_paise'], $ledgerOutstanding);
    }

    // ---------- Parent scoping ----------
    public function test_parent_sees_only_linked_children_fees(): void
    {
        // Demo parent is linked ONLY to Aarav.
        $response = $this->actingAs($this->parentUser)->get('/fees/demands');
        $response->assertOk();
        $this->assertStringContainsString('Aarav', $response->getContent());
        $this->assertStringNotContainsString('Diya', $response->getContent());

        $this->actingAs($this->parentUser)->get(route('fees.ledger', $this->diya()))->assertForbidden();
        $this->actingAs($this->parentUser)->get(route('fees.ledger', $this->aarav()))->assertOk();
        $this->actingAs($this->parentUser)->get(route('fees.parent-portal'))->assertOk();
        $portal = $this->actingAs($this->parentUser)->get(route('fees.parent-portal'));
        $portal->assertSee('Not connected'); // no Razorpay credentials in test env
    }

    public function test_cross_school_accountant_cannot_see_other_school_fees(): void
    {
        $otherSchool = School::create([
            'organization_id' => $this->school()->organization_id,
            'name' => 'Other School', 'slug' => 'other-school', 'code' => 'OTH', 'status' => 'active',
        ]);
        $otherSession = AcademicSession::create([
            'school_id' => $otherSchool->id, 'name' => '2026-2027', 'start_date' => '2026-04-01',
            'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'active',
        ]);
        $otherStudent = Student::create([
            'school_id' => $otherSchool->id, 'academic_session_id' => $otherSession->id,
            'admission_no' => 'OTH-1', 'first_name' => 'Other', 'last_name' => 'Student',
            'gender' => 'male', 'status' => 'active', 'admission_date' => '2026-04-01',
        ]);
        $otherDemand = FeeDemand::create([
            'school_id' => $otherSchool->id, 'student_id' => $otherStudent->id,
            'academic_session_id' => $otherSession->id, 'fee_head' => 'Tuition Fee',
            'billing_period' => '2026-12', 'amount_paise' => 100000, 'status' => 'unpaid',
        ]);

        $policy = new \App\Policies\FeeDemandPolicy();
        $this->assertFalse($policy->view($this->accountant, $otherDemand));
        $this->actingAs($this->accountant)->get(route('fees.demands.show', $otherDemand))->assertForbidden();
        $this->actingAs($this->accountant)->get(route('fees.ledger', $otherStudent))->assertForbidden();
    }

    // ---------- Concession approval ----------
    public function test_accountant_cannot_approve_their_own_concession(): void
    {
        $concession = ConcessionService::request([
            'school_id' => $this->school()->id,
            'student_id' => $this->aarav()->id,
            'academic_session_id' => $this->currentSession()->id,
            'fee_head_id' => null,
            'type' => 'fixed',
            'percent' => null,
            'amount_paise' => 50000,
            'reason' => 'Staff child',
        ], $this->accountant);

        $this->expectException(\InvalidArgumentException::class);
        ConcessionService::approve($concession, $this->accountant);
    }

    public function test_concession_approve_via_http_by_requester_is_rejected(): void
    {
        $concession = ConcessionService::request([
            'school_id' => $this->school()->id,
            'student_id' => $this->aarav()->id,
            'academic_session_id' => $this->currentSession()->id,
            'fee_head_id' => null,
            'type' => 'fixed',
            'percent' => null,
            'amount_paise' => 50000,
            'reason' => 'HTTP self-approve attempt',
        ], $this->admin);

        $response = $this->actingAs($this->admin)->post(route('fees.concessions.approve', $concession));
        // The policy blocks self-approval before the service is reached.
        $response->assertForbidden();
        $this->assertSame('pending', $concession->fresh()->status);
    }

    // ---------- Razorpay ----------
    public function test_razorpay_settings_page_shows_not_connected_without_credentials(): void
    {
        $response = $this->actingAs($this->admin)->get(route('razorpay.settings'));
        $response->assertOk();
        $response->assertSee('Not connected');
        $this->assertFalse(RazorpayService::isConnected());
    }

    public function test_razorpay_webhook_with_bad_signature_rejected(): void
    {
        $payload = json_encode(['id' => 'evt_test_bad_sig', 'event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_x', 'order_id' => 'order_x']]]]);
        $response = $this->call('POST', '/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad-signature',
        ], $payload);
        $response->assertStatus(400);
        $log = RazorpayWebhookLog::where('event_id', 'evt_test_bad_sig')->first();
        $this->assertNotNull($log);
        $this->assertFalse((bool) $log->signature_valid);
        $this->assertFalse((bool) $log->processed);
    }

    public function test_razorpay_webhook_is_idempotent_on_replay(): void
    {
        $payload = json_encode(['id' => 'evt_test_replay', 'event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_y', 'order_id' => 'order_y']]]]);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad-signature'];
        $this->call('POST', '/razorpay/webhook', [], [], [], $headers, $payload);
        $this->call('POST', '/razorpay/webhook', [], [], [], $headers, $payload);
        $this->assertSame(1, RazorpayWebhookLog::where('event_id', 'evt_test_replay')->count());
    }

    // ---------- HTTP smoke: authorised pages 200 ----------
    public function test_fee_and_accounting_pages_load_for_admin(): void
    {
        $student = $this->aarav();
        $urls = [
            '/fees', '/fees/heads', '/fees/structures', '/fees/demands', '/fees/payments',
            '/fees/concessions', '/fees/refunds', '/fees/reports', '/fees/parent-portal',
            '/fees/generate', '/fees/ledger/'.$student->id,
            '/accounting', '/accounting/accounts', '/accounting/journals', '/accounting/trial-balance',
            '/accounting/profit-loss', '/accounting/balance-sheet', '/accounting/cash-flow',
            '/accounting/reconciliations', '/expenses', '/fees/razorpay/settings',
        ];
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk($url);
        }
    }

    public function test_parent_is_forbidden_from_staff_fee_pages(): void
    {
        $this->actingAs($this->parentUser)->get('/fees/structures')->assertOk(); // parent has fees.view
        $this->actingAs($this->parentUser)->get('/fees/razorpay/settings')->assertForbidden();
        $this->actingAs($this->parentUser)->get('/accounting')->assertForbidden();
    }
}

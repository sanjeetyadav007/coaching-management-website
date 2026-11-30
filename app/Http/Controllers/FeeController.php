<?php

namespace App\Http\Controllers;

use App\Exports\FeesReportExport;
use App\Models\AcademicSession;
use App\Models\FeeConcession;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\ConcessionService;
use App\Services\FeeDemandService;
use App\Services\FeePaymentService;
use App\Services\LedgerService;
use App\Services\ReceiptService;
use App\Services\ReportService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class FeeController extends Controller
{
    private function school(): \App\Models\School
    {
        return auth()->user()->school ?? \App\Models\School::firstOrFail();
    }

    private function currentSession(): ?AcademicSession
    {
        return AcademicSession::where('school_id', $this->school()->id)->where('is_current', true)->first()
            ?? AcademicSession::where('school_id', $this->school()->id)->first();
    }

    /** Students the signed-in user may see fees for (parent: linked children only). */
    private function scopedStudentIds(): ?array
    {
        $user = auth()->user();
        if ($user->hasRoleName('Parent/Guardian')) {
            return $user->linkedStudentIds() ?: ['__none__'];
        }
        if ($user->hasRoleName('Student')) {
            $student = Student::where('user_id', $user->id)->first();

            return $student ? [$student->id] : ['__none__'];
        }

        return null; // staff: whole school
    }

    private function filters(Request $request): array
    {
        return $request->only(['academic_session_id', 'class_id', 'section_id', 'from', 'to', 'month', 'method', 'status']);
    }

    // ---------- Dashboard ----------
    public function dashboard(Request $request)
    {
        $school = $this->school();
        $session = $this->currentSession();
        $sessionId = $request->input('academic_session_id', $session?->id);
        $filters = array_filter(['academic_session_id' => $sessionId]);

        $collection = ReportService::collection($school, $filters);
        $outstanding = ReportService::outstanding($school, $filters);
        $defaulters = ReportService::defaulters($school, $filters);
        $byHead = ReportService::byHead($school, $filters);
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();
        $recentPayments = FeePayment::where('school_id', $school->id)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($this->scopedStudentIds(), fn ($q, $ids) => $q->whereIn('student_id', $ids))
            ->with('student')->latest('paid_at')->limit(10)->get();

        return view('fees.dashboard', compact('school', 'session', 'sessions', 'sessionId', 'collection', 'outstanding', 'defaulters', 'byHead', 'recentPayments'));
    }

    // ---------- Fee heads ----------
    public function heads()
    {
        $heads = FeeHead::where('school_id', $this->school()->id)->orderBy('name')->paginate(25);

        return view('fees.heads-index', compact('heads'));
    }

    public function headStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:30|alpha_dash',
            'category' => 'required|in:'.implode(',', FeeHead::CATEGORIES),
            'description' => 'nullable|string|max:500',
        ]);
        FeeHead::create(array_merge($data, ['school_id' => $this->school()->id, 'code' => strtoupper($data['code'])]));

        return back()->with('success', 'Fee head created.');
    }

    public function headUpdate(Request $request, FeeHead $head)
    {
        $this->ensureSchoolScope($head);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:'.implode(',', FeeHead::CATEGORIES),
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);
        $head->update($data);

        return back()->with('success', 'Fee head updated.');
    }

    public function headDestroy(FeeHead $head)
    {
        $this->ensureSchoolScope($head);
        if (FeeStructure::where('fee_head_id', $head->id)->exists() || FeeDemand::where('fee_head_id', $head->id)->exists()) {
            return back()->withErrors(['head' => 'This fee head is in use by structures or demands and cannot be deleted.']);
        }
        $head->delete();

        return back()->with('success', 'Fee head deleted.');
    }

    // ---------- Fee structures ----------
    public function structures(Request $request)
    {
        $school = $this->school();
        $structures = FeeStructure::where('school_id', $school->id)
            ->with(['feeHead', 'schoolClass', 'section', 'student'])
            ->when($request->input('fee_head_id'), fn ($q, $v) => $q->where('fee_head_id', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
        $heads = FeeHead::where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::where('school_id', $school->id)->orderBy('name')->get();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();

        return view('fees.structures-index', compact('structures', 'heads', 'classes', 'sessions'));
    }

    public function structureForm(?FeeStructure $structure = null)
    {
        $school = $this->school();
        if ($structure?->exists) {
            $this->ensureSchoolScope($structure);
        }
        $heads = FeeHead::where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::where('school_id', $school->id)->orderBy('name')->get();
        $sections = Section::whereIn('class_id', $classes->pluck('id'))->orderBy('name')->get();
        $students = Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();

        return view('fees.structure-form', compact('structure', 'heads', 'classes', 'sections', 'students', 'sessions'));
    }

    public function structureStore(Request $request)
    {
        $school = $this->school();
        $data = $request->validate([
            'fee_head_id' => 'required|exists:fee_heads,id',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'class_id' => 'nullable|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'student_id' => 'nullable|exists:students,id',
            'plan' => 'required|in:'.implode(',', FeeStructure::PLANS),
            'amount_rupees' => 'required|numeric|min:0|max:10000000',
            'due_day' => 'nullable|integer|min:1|max:28',
            'installments' => 'nullable|integer|min:1|max:12',
            'first_due_date' => 'nullable|date',
            'late_fee_type' => 'required|in:none,flat,per_day,percentage',
            'late_fee_rupees' => 'nullable|numeric|min:0',
            'late_fee_percent' => 'nullable|numeric|min:0|max:100',
            'grace_days' => 'nullable|integer|min:0|max:90',
            'installment_rows' => 'nullable|array',
            'installment_rows.*.due_date' => 'nullable|date',
            'installment_rows.*.amount_rupees' => 'nullable|numeric|min:0',
        ]);
        $head = FeeHead::findOrFail($data['fee_head_id']);
        $this->ensureSchoolScope($head);

        $structure = DB::transaction(function () use ($school, $data) {
            $s = FeeStructure::create([
                'school_id' => $school->id,
                'academic_session_id' => $data['academic_session_id'],
                'fee_head_id' => $data['fee_head_id'],
                'class_id' => $data['class_id'] ?? null,
                'section_id' => $data['section_id'] ?? null,
                'student_id' => $data['student_id'] ?? null,
                'plan' => $data['plan'],
                'amount_paise' => Money::toPaise($data['amount_rupees']),
                'due_day' => $data['due_day'] ?? null,
                'installments' => $data['installments'] ?? 1,
                'first_due_date' => $data['first_due_date'] ?? null,
                'late_fee_type' => $data['late_fee_type'],
                'late_fee_amount_paise' => Money::toPaise($data['late_fee_rupees'] ?? 0),
                'late_fee_percent' => $data['late_fee_percent'] ?? 0,
                'grace_days' => $data['grace_days'] ?? 0,
                'is_active' => true,
            ]);
            if ($data['plan'] === 'custom' && ! empty($data['installment_rows'])) {
                $no = 0;
                foreach ($data['installment_rows'] as $row) {
                    if (empty($row['due_date'])) {
                        continue;
                    }
                    $no++;
                    $s->installments()->create([
                        'installment_no' => $no,
                        'due_date' => $row['due_date'],
                        'amount_paise' => Money::toPaise($row['amount_rupees'] ?? 0),
                    ]);
                }
            }

            return $s;
        });

        return redirect()->route('fees.structures.index')->with('success', 'Fee structure created.');
    }

    public function structureUpdate(Request $request, FeeStructure $structure)
    {
        $this->ensureSchoolScope($structure);
        $data = $request->validate([
            'amount_rupees' => 'required|numeric|min:0|max:10000000',
            'due_day' => 'nullable|integer|min:1|max:28',
            'late_fee_type' => 'required|in:none,flat,per_day,percentage',
            'late_fee_rupees' => 'nullable|numeric|min:0',
            'late_fee_percent' => 'nullable|numeric|min:0|max:100',
            'grace_days' => 'nullable|integer|min:0|max:90',
            'is_active' => 'nullable|boolean',
        ]);
        $structure->update([
            'amount_paise' => Money::toPaise($data['amount_rupees']),
            'due_day' => $data['due_day'] ?? null,
            'late_fee_type' => $data['late_fee_type'],
            'late_fee_amount_paise' => Money::toPaise($data['late_fee_rupees'] ?? 0),
            'late_fee_percent' => $data['late_fee_percent'] ?? 0,
            'grace_days' => $data['grace_days'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Fee structure updated.');
    }

    public function structureDestroy(FeeStructure $structure)
    {
        $this->ensureSchoolScope($structure);
        if (FeeDemand::where('fee_structure_id', $structure->id)->exists()) {
            return back()->withErrors(['structure' => 'This structure already generated demands and cannot be deleted. Deactivate it instead.']);
        }
        $structure->delete();

        return back()->with('success', 'Fee structure deleted.');
    }

    // ---------- Demands ----------
    public function demands(Request $request)
    {
        $school = $this->school();
        $demands = FeeDemand::where('school_id', $school->id)
            ->with(['student', 'academicSession'])
            ->when($this->scopedStudentIds(), fn ($q, $ids) => $q->whereIn('student_id', $ids))
            ->when($request->input('academic_session_id'), fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('fee_head'), fn ($q, $v) => $q->where('fee_head', $v))
            ->when($request->input('billing_period'), fn ($q, $v) => $q->where('billing_period', $v))
            ->when($request->input('search'), function ($q, $v) {
                $q->whereIn('student_id', Student::where('first_name', 'like', "%{$v}%")->orWhere('last_name', 'like', "%{$v}%")->orWhere('admission_no', 'like', "%{$v}%")->pluck('id'));
            })
            ->orderByDesc('due_date')->paginate(25)->withQueryString();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();
        $heads = FeeHead::where('school_id', $school->id)->orderBy('name')->get();

        return view('fees.demands-index', compact('demands', 'sessions', 'heads'));
    }

    public function demandShow(FeeDemand $demand)
    {
        $this->ensureSchoolScope($demand);
        $this->authorize('view', $demand);
        $demand->load(['student', 'feeHead', 'feeStructure', 'allocations.payment']);

        return view('fees.demand-show', compact('demand'));
    }

    public function generateForm()
    {
        $school = $this->school();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();

        return view('fees.generate-form', compact('sessions'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'billing_month' => 'required|date_format:Y-m',
        ]);
        $session = AcademicSession::findOrFail($data['academic_session_id']);
        $this->ensureSchoolScope($session);
        $result = FeeDemandService::generateForMonth($this->school(), $session, $data['billing_month'], auth()->id());

        return back()->with('success', "Demand generation complete: {$result['created']} created, {$result['skipped']} already existed (skipped).");
    }

    public function applyLateFees(Request $request)
    {
        $data = $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
        $session = AcademicSession::findOrFail($data['academic_session_id']);
        $this->ensureSchoolScope($session);
        $updated = FeeDemandService::applyLateFees($this->school(), $session, null, auth()->id());

        return back()->with('success', "Late fees applied/updated on {$updated} demand(s).");
    }

    public function demandWaive(Request $request, FeeDemand $demand)
    {
        $this->ensureSchoolScope($demand);
        $this->authorize('update', $demand);
        $request->validate(['reason' => 'nullable|string|max:500']);
        if ($demand->status === 'paid') {
            return back()->withErrors(['demand' => 'A fully paid demand cannot be waived.']);
        }
        $outstanding = $demand->outstandingPaise();
        $demand->update(['status' => 'waived', 'waived_at' => now(), 'notes' => $request->input('reason')]);
        if ($outstanding > 0) {
            LedgerService::append($demand->school_id, $demand->student_id, $demand->academic_session_id, 'adjustment', -$outstanding, FeeDemand::class, $demand->id, 'Demand waived'.($request->input('reason') ? ': '.$request->input('reason') : ''), auth()->id());
        }

        return back()->with('success', 'Demand waived.');
    }

    public function demandCancel(FeeDemand $demand)
    {
        $this->ensureSchoolScope($demand);
        $this->authorize('update', $demand);
        if ($demand->allocatedPaise() > 0) {
            return back()->withErrors(['demand' => 'A demand with payments cannot be cancelled. Refund or waive instead.']);
        }
        $outstanding = $demand->outstandingPaise();
        $demand->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        if ($outstanding > 0) {
            LedgerService::append($demand->school_id, $demand->student_id, $demand->academic_session_id, 'adjustment', -$outstanding, FeeDemand::class, $demand->id, 'Demand cancelled', auth()->id());
        }

        return back()->with('success', 'Demand cancelled.');
    }

    // ---------- Payments ----------
    public function payments(Request $request)
    {
        $school = $this->school();
        $payments = FeePayment::where('school_id', $school->id)
            ->with(['student'])
            ->when($this->scopedStudentIds(), fn ($q, $ids) => $q->whereIn('student_id', $ids))
            ->when($request->input('method'), fn ($q, $v) => $q->where('method', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('academic_session_id'), fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($request->input('search'), fn ($q, $v) => $q->where('receipt_no', 'like', "%{$v}%"))
            ->orderByDesc('paid_at')->paginate(25)->withQueryString();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();

        return view('fees.payments-index', compact('payments', 'sessions'));
    }

    public function paymentForm(Request $request)
    {
        $school = $this->school();
        $students = Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get();
        $selectedStudent = $request->input('student_id') ? Student::find($request->input('student_id')) : null;
        if ($selectedStudent) {
            $this->ensureSchoolScope($selectedStudent);
        }
        $demands = $selectedStudent
            ? FeeDemand::where('student_id', $selectedStudent->id)->whereIn('status', ['unpaid', 'partial'])->orderBy('due_date')->get()
            : collect();
        $session = $this->currentSession();
        $idempotencyKey = 'pay_'.Str::uuid();

        return view('fees.payment-form', compact('students', 'selectedStudent', 'demands', 'session', 'idempotencyKey'));
    }

    public function paymentStore(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
            'amount_rupees' => 'required|numeric|min:0.01|max:10000000',
            'method' => 'required|in:'.implode(',', FeePayment::METHODS),
            'reference_no' => 'nullable|string|max:100',
            'cheque_no' => 'nullable|string|max:50',
            'cheque_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:500',
            'paid_at' => 'nullable|date',
            'idempotency_key' => 'nullable|string|max:100',
            'allocations' => 'nullable|array',
            'allocations.*' => 'nullable|numeric|min:0',
        ]);
        $student = Student::findOrFail($data['student_id']);
        $this->ensureSchoolScope($student);
        $allocations = [];
        foreach ($data['allocations'] ?? [] as $demandId => $rupees) {
            $paise = Money::toPaise($rupees);
            if ($paise > 0) {
                $allocations[] = ['fee_demand_id' => $demandId, 'amount_paise' => $paise];
            }
        }

        try {
            $payment = FeePaymentService::recordPayment([
                'school_id' => $this->school()->id,
                'student_id' => $student->id,
                'academic_session_id' => $data['academic_session_id'] ?? $this->currentSession()?->id,
                'amount_paise' => Money::toPaise($data['amount_rupees']),
                'method' => $data['method'],
                'reference_no' => $data['reference_no'] ?? null,
                'cheque_no' => $data['cheque_no'] ?? null,
                'cheque_date' => $data['cheque_date'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'allocations' => $allocations,
            ], $data['idempotency_key'] ?? 'pay_'.Str::uuid(), auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()])->withInput();
        }

        return redirect()->route('fees.payments.show', $payment)->with('success', "Payment recorded. Receipt {$payment->receipt_no} issued.");
    }

    public function paymentShow(FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('view', $payment);
        $payment->load(['student', 'allocations.feeDemand', 'refunds']);

        return view('fees.payment-show', compact('payment'));
    }

    public function paymentVerify(FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('update', $payment);
        try {
            FeePaymentService::verifyPayment($payment, auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Payment verified and posted to accounting.');
    }

    /** Apply an unallocated advance payment to outstanding demands (oldest first). */
    public function paymentApplyAdvance(FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('update', $payment);
        $applied = FeePaymentService::applyAdvance($payment, auth()->user());

        return back()->with('success', $applied > 0
            ? 'Advance applied: '.\App\Support\Money::format($applied).' allocated to outstanding demands.'
            : 'No unallocated advance (or no outstanding demands) for this payment.');
    }

    public function paymentCancel(Request $request, FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('update', $payment);
        try {
            FeePaymentService::cancelPayment($payment, auth()->user(), $request->input('reason'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', "Payment cancelled. Receipt {$payment->receipt_no} is voided (number never reused).");
    }

    public function receiptPdf(FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('view', $payment);
        if ($payment->status === 'cancelled') {
            return back()->withErrors(['receipt' => 'This receipt is voided (payment cancelled).']);
        }

        return ReceiptService::receiptPdf($payment);
    }

    public function receiptPrint(FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('view', $payment);
        $payment->load(['student', 'school', 'allocations.feeDemand']);

        return view('fees.receipt-pdf', compact('payment'));
    }

    // ---------- Student ledger ----------
    public function ledger(Student $student, Request $request)
    {
        $this->ensureSchoolScope($student);
        $user = auth()->user();
        if ($user->hasRoleName('Parent/Guardian') && ! in_array($student->id, $user->linkedStudentIds(), true)) {
            abort(403);
        }
        if ($user->hasRoleName('Student') && $student->user_id !== $user->id) {
            abort(403);
        }
        $sessionId = $request->input('academic_session_id', $student->academic_session_id);
        $ledger = LedgerService::ledgerFor($student, $sessionId);
        $demands = FeeDemand::where('student_id', $student->id)->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))->orderBy('due_date')->get();
        $sessions = AcademicSession::where('school_id', $student->school_id)->orderByDesc('start_date')->get();

        return view('fees.ledger', compact('student', 'ledger', 'demands', 'sessions', 'sessionId'));
    }

    // ---------- Concessions ----------
    public function concessions(Request $request)
    {
        $school = $this->school();
        $concessions = FeeConcession::where('school_id', $school->id)
            ->with(['student', 'feeHead', 'requester', 'approver'])
            ->when($this->scopedStudentIds(), fn ($q, $ids) => $q->whereIn('student_id', $ids))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
        $students = Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get();
        $heads = FeeHead::where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get();
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();

        return view('fees.concessions-index', compact('concessions', 'students', 'heads', 'sessions'));
    }

    public function concessionStore(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'fee_head_id' => 'nullable|exists:fee_heads,id',
            'type' => 'required|in:'.implode(',', FeeConcession::TYPES),
            'percent' => 'nullable|numeric|min:0|max:100',
            'amount_rupees' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
            'valid_from' => 'nullable|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
        ]);
        if ($data['type'] === 'percentage' && empty($data['percent'])) {
            return back()->withErrors(['percent' => 'A percentage concession needs a percent value.'])->withInput();
        }
        $student = Student::findOrFail($data['student_id']);
        $this->ensureSchoolScope($student);
        ConcessionService::request([
            'school_id' => $this->school()->id,
            'student_id' => $data['student_id'],
            'academic_session_id' => $data['academic_session_id'],
            'fee_head_id' => $data['fee_head_id'] ?? null,
            'type' => $data['type'],
            'percent' => $data['percent'] ?? null,
            'amount_paise' => Money::toPaise($data['amount_rupees'] ?? 0),
            'reason' => $data['reason'] ?? null,
            'valid_from' => $data['valid_from'] ?? null,
            'valid_to' => $data['valid_to'] ?? null,
        ], auth()->user());

        return back()->with('success', 'Concession requested — it needs approval by someone other than you.');
    }

    public function concessionApprove(FeeConcession $concession)
    {
        $this->ensureSchoolScope($concession);
        $this->authorize('approve', $concession);
        try {
            ConcessionService::approve($concession, auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['concession' => $e->getMessage()]);
        }

        return back()->with('success', 'Concession approved.');
    }

    public function concessionReject(FeeConcession $concession)
    {
        $this->ensureSchoolScope($concession);
        $this->authorize('approve', $concession);
        try {
            ConcessionService::reject($concession, auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['concession' => $e->getMessage()]);
        }

        return back()->with('success', 'Concession rejected.');
    }

    // ---------- Refunds ----------
    public function refunds(Request $request)
    {
        $school = $this->school();
        $refunds = FeeRefund::where('school_id', $school->id)
            ->with(['student', 'payment', 'requester', 'approver'])
            ->when($this->scopedStudentIds(), fn ($q, $ids) => $q->whereIn('student_id', $ids))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();

        return view('fees.refunds-index', compact('refunds'));
    }

    public function refundStore(Request $request, FeePayment $payment)
    {
        $this->ensureSchoolScope($payment);
        $this->authorize('update', $payment);
        $data = $request->validate([
            'amount_rupees' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
        ]);
        try {
            FeePaymentService::requestRefund($payment, Money::toPaise($data['amount_rupees']), $data['reason'], auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('success', 'Refund requested — it needs approval by someone other than you.');
    }

    public function refundProcess(FeeRefund $refund)
    {
        $this->ensureSchoolScope($refund);
        if ($refund->requested_by === auth()->id()) {
            return back()->withErrors(['refund' => 'A refund cannot be approved by the person who requested it.']);
        }
        try {
            FeePaymentService::processRefund($refund, auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('success', 'Refund processed; ledger and accounting reversed.');
    }

    // ---------- Reports ----------
    public function reports(Request $request)
    {
        $school = $this->school();
        $type = $request->input('type', 'collection');
        $filters = array_filter($this->filters($request));
        $sessions = AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get();
        $classes = SchoolClass::where('school_id', $school->id)->orderBy('name')->get();
        $data = match ($type) {
            'outstanding' => ReportService::outstanding($school, $filters),
            'defaulter' => ReportService::defaulters($school, $filters),
            'head' => ReportService::byHead($school, $filters),
            'class' => ReportService::byClass($school, $filters),
            'concession' => ['rows' => ReportService::concessions($school, $filters)],
            'refund' => ['rows' => ReportService::refunds($school, $filters)],
            'late-fee' => ReportService::lateFees($school, $filters),
            'advance' => ReportService::advances($school, $filters),
            default => ReportService::collection($school, $filters),
        };
        $format = $request->input('format');
        if ($format && in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            return $this->exportReport($type, $data, $filters);
        }

        return view('fees.reports-index', compact('type', 'data', 'sessions', 'classes', 'filters'));
    }

    private function exportReport(string $type, array $data, array $filters)
    {
        $format = request()->input('format');
        [$headings, $rows] = $this->reportRows($type, $data);
        $filename = "fees-{$type}-report-".now()->format('Y-m-d');

        if ($format === 'xlsx') {
            return Excel::download(new FeesReportExport($rows, $headings), $filename.'.xlsx');
        }
        if ($format === 'pdf') {
            $pdf = Pdf::loadView('fees.report-pdf', ['type' => $type, 'headings' => $headings, 'rows' => $rows, 'filters' => $filters]);

            return $pdf->download($filename.'.pdf');
        }
        // CSV
        $callback = function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headings);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, $filename.'.csv', ['Content-Type' => 'text/csv']);
    }

    private function reportRows(string $type, array $data): array
    {
        $money = fn ($p) => Money::fromPaise((int) $p);
        switch ($type) {
            case 'collection':
                $rows = [];
                foreach ($data['rows'] as $p) {
                    $rows[] = [$p->paid_at?->format('d-m-Y'), $p->receipt_no, $p->student?->fullName() ?? '—', $p->method, $money($p->amount_paise), $p->status];
                }

                return [['Date', 'Receipt', 'Student', 'Method', 'Amount (₹)', 'Status'], $rows];
            case 'outstanding':
            case 'defaulter':
                $rows = [];
                foreach ($data['rows'] as $r) {
                    $rows[] = [$r['student']->fullName(), $r['student']->admission_no, $money($r['demanded_paise']), $money($r['paid_paise']), $money($r['outstanding_paise']), $money($r['overdue_paise'])];
                }

                return [['Student', 'Admission No', 'Demanded (₹)', 'Paid (₹)', 'Outstanding (₹)', 'Overdue (₹)'], $rows];
            case 'head':
                $rows = [];
                foreach ($data['rows'] as $r) {
                    $rows[] = [$r->head, $r->payments, $money($r->total_paise)];
                }

                return [['Fee Head', 'Payments', 'Collected (₹)'], $rows];
            case 'class':
                $rows = [];
                foreach ($data['rows'] as $r) {
                    $rows[] = [$r->class_name, $r->payments, $money($r->total_paise)];
                }

                return [['Class', 'Payments', 'Collected (₹)'], $rows];
            case 'concession':
                $rows = [];
                foreach ($data['rows'] as $c) {
                    $rows[] = [$c->student?->fullName() ?? '—', $c->type, $c->percent ?? Money::fromPaise((int) $c->amount_paise), $c->status, $c->created_at->format('d-m-Y')];
                }

                return [['Student', 'Type', 'Value', 'Status', 'Requested'], $rows];
            case 'refund':
                $rows = [];
                foreach ($data['rows'] as $r) {
                    $rows[] = [$r->student?->fullName() ?? '—', $r->payment?->receipt_no ?? '—', $money($r->amount_paise), $r->status, $r->created_at->format('d-m-Y')];
                }

                return [['Student', 'Receipt', 'Amount (₹)', 'Status', 'Requested'], $rows];
            case 'late-fee':
                $rows = [];
                foreach ($data['rows'] as $d) {
                    $rows[] = [$d->student?->fullName() ?? '—', $d->fee_head, $d->billing_period, $d->due_date?->format('d-m-Y'), $money($d->late_fee_paise)];
                }

                return [['Student', 'Fee Head', 'Period', 'Due Date', 'Late Fee (₹)'], $rows];
            case 'advance':
                $rows = [];
                foreach ($data['rows'] as $p) {
                    $rows[] = [$p->student?->fullName() ?? '—', $p->receipt_no, $p->paid_at?->format('d-m-Y'), $money($p->unapplied_paise)];
                }

                return [['Student', 'Receipt', 'Paid On', 'Unapplied Advance (₹)'], $rows];
            default:
                return [[], []];
        }
    }

    // ---------- Parent fee portal ----------
    public function parentPortal(Request $request)
    {
        $user = auth()->user();
        $studentIds = $this->scopedStudentIds();
        $students = Student::whereIn('id', $studentIds ?? ['__none__'])
            ->with(['schoolClass', 'section'])
            ->get();
        $children = [];
        foreach ($students as $student) {
            $sessionId = $student->academic_session_id;
            $demands = FeeDemand::where('student_id', $student->id)->whereNotIn('status', ['waived', 'cancelled'])->orderBy('due_date')->get();
            $payments = FeePayment::where('student_id', $student->id)->orderByDesc('paid_at')->limit(10)->get();
            $concessions = FeeConcession::where('student_id', $student->id)->where('status', 'approved')->get();
            $ledger = LedgerService::ledgerFor($student, $sessionId);
            $children[] = compact('student', 'demands', 'payments', 'concessions', 'ledger');
        }
        $heads = FeeHead::where('school_id', $this->school()->id)->where('is_active', true)->orderBy('name')->get();
        $razorpay = \App\Services\RazorpayService::status();
        $notifications = \App\Models\AppNotification::where('user_id', $user->id)->where('type', 'fee')->latest()->limit(10)->get();

        return view('fees.parent-portal', compact('children', 'heads', 'razorpay', 'notifications'));
    }

    // ---------- Fee reminders (in-app notifications to parents of defaulters) ----------
    public function sendReminders(Request $request)
    {
        $data = $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
        $session = AcademicSession::findOrFail($data['academic_session_id']);
        $this->ensureSchoolScope($session);
        $defaulters = ReportService::defaulters($this->school(), ['academic_session_id' => $session->id]);
        $sent = 0;
        foreach ($defaulters['rows'] as $row) {
            $student = $row['student'];
            FeePaymentService::notifyParents($student, 'Fee reminder: '.Money::format((int) $row['overdue_paise']).' is overdue for '.$student->fullName().'. Please pay at the earliest.');
            $sent++;
        }

        return back()->with('success', "Fee reminders sent to parents of {$sent} defaulter(s) (in-app notification).");
    }
}

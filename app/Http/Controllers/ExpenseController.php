<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AccountingService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    private function school(): \App\Models\School
    {
        return auth()->user()->school ?? \App\Models\School::firstOrFail();
    }

    public function index(Request $request)
    {
        $school = $this->school();
        $expenses = Expense::where('school_id', $school->id)
            ->with(['category', 'requester', 'approver'])
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('expense_category_id'), fn ($q, $v) => $q->where('expense_category_id', $v))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
        $categories = ExpenseCategory::where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get();

        return view('expenses.index', compact('expenses', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('school_id', $this->school()->id)->where('is_active', true)->orderBy('name')->get();

        return view('expenses.form', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'vendor_name' => 'nullable|string|max:150',
            'bill_no' => 'nullable|string|max:80',
            'bill_date' => 'nullable|date',
            'amount_rupees' => 'required|numeric|min:0.01|max:10000000',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:'.implode(',', Expense::ALLOWED_ATTACHMENT_MIMES).'|max:5120',
        ]);
        $category = ExpenseCategory::findOrFail($data['expense_category_id']);
        $this->ensureSchoolScope($category);
        $path = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('expenses', 'local');
        }
        Expense::create([
            'school_id' => $this->school()->id,
            'expense_category_id' => $category->id,
            'vendor_name' => $data['vendor_name'] ?? null,
            'bill_no' => $data['bill_no'] ?? null,
            'bill_date' => $data['bill_date'] ?? null,
            'amount_paise' => Money::toPaise($data['amount_rupees']),
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
            'attachment_path' => $path,
            'requested_by' => auth()->id(),
        ]);

        return redirect()->route('expenses.index')->with('success', 'Expense recorded — pending approval.');
    }

    public function show(Expense $expense)
    {
        $this->ensureSchoolScope($expense);
        $this->authorize('view', $expense);
        $expense->load(['category', 'requester', 'approver', 'journalEntry']);

        return view('expenses.show', compact('expense'));
    }

    public function approve(Expense $expense)
    {
        $this->ensureSchoolScope($expense);
        $this->authorize('approve', $expense);
        if ($expense->status !== 'pending') {
            return back()->withErrors(['expense' => 'Only a pending expense can be approved.']);
        }
        $expense->update(['status' => 'approved', 'approved_by' => auth()->id()]);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'expense.approve', 'module' => 'accounting',
            'record_type' => Expense::class, 'record_id' => $expense->id,
            'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'approved', 'amount_paise' => $expense->amount_paise],
            'ip_address' => request()->ip()]);

        return back()->with('success', 'Expense approved.');
    }

    public function reject(Expense $expense)
    {
        $this->ensureSchoolScope($expense);
        $this->authorize('approve', $expense);
        if ($expense->status !== 'pending') {
            return back()->withErrors(['expense' => 'Only a pending expense can be rejected.']);
        }
        $expense->update(['status' => 'rejected', 'approved_by' => auth()->id()]);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'expense.reject', 'module' => 'accounting',
            'record_type' => Expense::class, 'record_id' => $expense->id,
            'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'rejected', 'amount_paise' => $expense->amount_paise],
            'ip_address' => request()->ip()]);

        return back()->with('success', 'Expense rejected.');
    }

    public function pay(Request $request, Expense $expense)
    {
        $this->ensureSchoolScope($expense);
        $data = $request->validate(['payment_method' => 'required|in:cash,bank_transfer,upi,cheque,other']);
        if ($expense->status !== 'approved') {
            return back()->withErrors(['expense' => 'Only an approved expense can be paid.']);
        }
        $entry = AccountingService::postExpensePayment($expense, $data['payment_method']);
        $expense->update(['status' => 'paid', 'payment_method' => $data['payment_method'], 'paid_at' => now(), 'journal_entry_id' => $entry->id]);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'expense.pay', 'module' => 'accounting',
            'record_type' => Expense::class, 'record_id' => $expense->id,
            'old_values' => ['status' => 'approved'], 'new_values' => ['status' => 'paid', 'payment_method' => $data['payment_method'], 'journal_entry_no' => $entry->entry_no],
            'ip_address' => request()->ip()]);

        return back()->with('success', "Expense paid — journal entry {$entry->entry_no} posted.");
    }

    public function downloadAttachment(Expense $expense)
    {
        $this->ensureSchoolScope($expense);
        $this->authorize('view', $expense);
        if (! $expense->attachment_path || ! Storage::disk('local')->exists($expense->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($expense->attachment_path);
    }
}

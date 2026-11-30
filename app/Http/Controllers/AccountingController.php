<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BankReconciliation;
use App\Models\JournalEntry;
use App\Models\School;
use App\Services\AccountingService;
use App\Support\Money;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    private function school(): School
    {
        return auth()->user()->school ?? School::firstOrFail();
    }

    public function dashboard(Request $request)
    {
        $school = $this->school();
        $from = $request->input('from');
        $to = $request->input('to');
        $pl = AccountingService::profitAndLoss($school, $from, $to);
        $cash = AccountingService::cashFlow($school, $from, $to);
        $trial = AccountingService::trialBalance($school, $from, $to);
        $cashAccounts = Account::where('school_id', $school->id)->where(function ($q) {
            $q->where('is_cash', true)->orWhere('is_bank', true);
        })->get()->map(fn (Account $a) => ['account' => $a, 'balance_paise' => AccountingService::bookBalancePaise($a)]);
        $recent = JournalEntry::where('school_id', $school->id)->with('lines.account')->latest('entry_date')->limit(10)->get();

        return view('accounting.dashboard', compact('school', 'pl', 'cash', 'trial', 'cashAccounts', 'recent', 'from', 'to'));
    }

    // ---------- Chart of accounts ----------
    public function accounts()
    {
        $accounts = Account::where('school_id', $this->school()->id)->orderBy('code')->paginate(25);

        return view('accounting.accounts-index', compact('accounts'));
    }

    public function accountStore(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'required|string|max:100',
            'type' => 'required|in:'.implode(',', Account::TYPES),
            'parent_id' => 'nullable|exists:accounts,id',
            'is_cash' => 'nullable|boolean',
            'is_bank' => 'nullable|boolean',
            'opening_balance_rupees' => 'nullable|numeric|min:0',
        ]);
        $school = $this->school();
        if (Account::where('school_id', $school->id)->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => 'An account with this code already exists.'])->withInput();
        }
        Account::create([
            'school_id' => $school->id,
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'parent_id' => $data['parent_id'] ?? null,
            'is_cash' => (bool) ($data['is_cash'] ?? false),
            'is_bank' => (bool) ($data['is_bank'] ?? false),
            'opening_balance_paise' => Money::toPaise($data['opening_balance_rupees'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', 'Account created.');
    }

    public function accountUpdate(Request $request, Account $account)
    {
        $this->ensureSchoolScope($account);
        $this->authorize('view', $account);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);
        $account->update(['name' => $data['name'], 'is_active' => (bool) ($data['is_active'] ?? true)]);

        return back()->with('success', 'Account updated.');
    }

    // ---------- Journals & vouchers ----------
    public function journals(Request $request)
    {
        $school = $this->school();
        $entries = JournalEntry::where('school_id', $school->id)
            ->with(['lines.account'])
            ->when($request->input('voucher_type'), fn ($q, $v) => $q->where('voucher_type', $v))
            ->when($request->input('from'), fn ($q, $v) => $q->whereDate('entry_date', '>=', $v))
            ->when($request->input('to'), fn ($q, $v) => $q->whereDate('entry_date', '<=', $v))
            ->orderByDesc('entry_date')->orderByDesc('created_at')->paginate(25)->withQueryString();

        return view('accounting.journals-index', compact('entries'));
    }

    public function journalShow(JournalEntry $entry)
    {
        $this->ensureSchoolScope($entry);
        $entry->load(['lines.account']);

        return view('accounting.journal-show', compact('entry'));
    }

    public function journalForm()
    {
        $accounts = Account::where('school_id', $this->school()->id)->where('is_active', true)->orderBy('code')->get();

        return view('accounting.journal-form', compact('accounts'));
    }

    public function journalStore(Request $request)
    {
        $data = $request->validate([
            'entry_date' => 'required|date',
            'voucher_type' => 'required|in:journal,payment,receipt,expense,contra',
            'narration' => 'nullable|string|max:500',
            'lines' => 'required|array|min:2',
            'lines.*.account_code' => 'required|exists:accounts,code',
            'lines.*.debit_rupees' => 'nullable|numeric|min:0',
            'lines.*.credit_rupees' => 'nullable|numeric|min:0',
        ]);
        $school = $this->school();
        $lines = [];
        foreach ($data['lines'] as $line) {
            $debit = Money::toPaise($line['debit_rupees'] ?? 0);
            $credit = Money::toPaise($line['credit_rupees'] ?? 0);
            if ($debit === 0 && $credit === 0) {
                continue;
            }
            $lines[] = ['account_code' => $line['account_code'], 'debit_paise' => $debit, 'credit_paise' => $credit];
        }
        if (count($lines) < 2) {
            return back()->withErrors(['lines' => 'A journal entry needs at least two lines with amounts.'])->withInput();
        }
        try {
            $entry = AccountingService::postJournal($school->id, $data['voucher_type'], $data['entry_date'], $data['narration'] ?? null, $lines, null, null, auth()->id());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['lines' => $e->getMessage()])->withInput();
        }
        // Manual journal entries are financial adjustments: audit them
        // (system-posted journals from payments/expenses are already
        // traceable through their own payment/expense audit rows).
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'accounting.journal.create', 'module' => 'accounting',
            'record_type' => JournalEntry::class, 'record_id' => $entry->id,
            'new_values' => ['entry_no' => $entry->entry_no, 'voucher_type' => $data['voucher_type'], 'entry_date' => $data['entry_date'], 'lines' => $lines],
            'ip_address' => $request->ip()]);

        return redirect()->route('accounting.journals.show', $entry)->with('success', "Journal entry {$entry->entry_no} posted (balanced).");
    }

    // ---------- General ledger ----------
    public function generalLedger(Request $request, ?Account $account = null)
    {
        $school = $this->school();
        $accounts = Account::where('school_id', $school->id)->orderBy('code')->get();
        $lines = collect();
        $balance = 0;
        if ($account) {
            $this->ensureSchoolScope($account);
            $lines = $account->journalLines()->with('journalEntry')
                ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')
                    ->when($request->input('from'), fn ($q, $v) => $q->whereDate('entry_date', '>=', $v))
                    ->when($request->input('to'), fn ($q, $v) => $q->whereDate('entry_date', '<=', $v)))
                ->orderBy('created_at')->get();
            $running = (int) $account->opening_balance_paise;
            foreach ($lines as $line) {
                $running += in_array($account->type, ['asset', 'expense'], true)
                    ? (int) $line->debit_paise - (int) $line->credit_paise
                    : (int) $line->credit_paise - (int) $line->debit_paise;
                $line->running_paise = $running;
            }
            $balance = $running;
        }

        return view('accounting.general-ledger', compact('accounts', 'account', 'lines', 'balance'));
    }

    // ---------- Financial statements ----------
    public function trialBalance(Request $request)
    {
        $school = $this->school();
        $trial = AccountingService::trialBalance($school, $request->input('from'), $request->input('to'));

        return view('accounting.trial-balance', ['trial' => $trial, 'from' => $request->input('from'), 'to' => $request->input('to')]);
    }

    public function profitLoss(Request $request)
    {
        $school = $this->school();
        $pl = AccountingService::profitAndLoss($school, $request->input('from'), $request->input('to'));
        $incomeRows = $this->accountTotals($school, 'income', $request->input('from'), $request->input('to'));
        $expenseRows = $this->accountTotals($school, 'expense', $request->input('from'), $request->input('to'));

        return view('accounting.profit-loss', ['pl' => $pl, 'incomeRows' => $incomeRows, 'expenseRows' => $expenseRows, 'from' => $request->input('from'), 'to' => $request->input('to')]);
    }

    public function balanceSheet(Request $request)
    {
        $school = $this->school();
        $bs = AccountingService::balanceSheet($school, $request->input('to'));
        $assetRows = $this->accountTotals($school, 'asset', null, $request->input('to'));
        $liabilityRows = $this->accountTotals($school, 'liability', null, $request->input('to'));
        $equityRows = $this->accountTotals($school, 'equity', null, $request->input('to'));

        return view('accounting.balance-sheet', ['bs' => $bs, 'assetRows' => $assetRows, 'liabilityRows' => $liabilityRows, 'equityRows' => $equityRows, 'to' => $request->input('to')]);
    }

    public function cashFlow(Request $request)
    {
        $school = $this->school();
        $cash = AccountingService::cashFlow($school, $request->input('from'), $request->input('to'));

        return view('accounting.cash-flow', ['cash' => $cash, 'from' => $request->input('from'), 'to' => $request->input('to')]);
    }

    private function accountTotals(School $school, string $type, ?string $from, ?string $to): array
    {
        $rows = [];
        foreach (Account::where('school_id', $school->id)->where('type', $type)->orderBy('code')->get() as $account) {
            $lines = $account->journalLines()->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')
                ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to)));
            $debits = (int) (clone $lines)->sum('debit_paise');
            $credits = (int) (clone $lines)->sum('credit_paise');
            $balance = in_array($type, ['asset', 'expense'], true)
                ? $debits - $credits + (int) $account->opening_balance_paise
                : $credits - $debits + (int) $account->opening_balance_paise;
            $rows[] = ['account' => $account, 'balance_paise' => $balance];
        }

        return $rows;
    }

    // ---------- Bank reconciliation ----------
    public function reconciliations()
    {
        $school = $this->school();
        $rows = BankReconciliation::where('school_id', $school->id)->with('account')->orderByDesc('statement_date')->paginate(25);
        $accounts = Account::where('school_id', $school->id)->where(function ($q) {
            $q->where('is_cash', true)->orWhere('is_bank', true);
        })->orderBy('code')->get();

        return view('accounting.reconciliations-index', compact('rows', 'accounts'));
    }

    public function reconciliationStore(Request $request)
    {
        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'statement_date' => 'required|date',
            'statement_balance_rupees' => 'required|numeric',
            'notes' => 'nullable|string|max:500',
        ]);
        $account = Account::findOrFail($data['account_id']);
        $this->ensureSchoolScope($account);
        $book = AccountingService::bookBalancePaise($account, $data['statement_date']);
        $statement = Money::toPaise($data['statement_balance_rupees']);
        $reconciliation = BankReconciliation::create([
            'school_id' => $this->school()->id,
            'account_id' => $account->id,
            'statement_date' => $data['statement_date'],
            'statement_balance_paise' => $statement,
            'book_balance_paise' => $book,
            'difference_paise' => $statement - $book,
            'status' => $statement === $book ? 'reconciled' : 'draft',
            'notes' => $data['notes'] ?? null,
            'reconciled_by' => $statement === $book ? auth()->id() : null,
        ]);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'accounting.reconciliation.create', 'module' => 'accounting',
            'record_type' => BankReconciliation::class, 'record_id' => $reconciliation->id,
            'new_values' => ['account_id' => $account->id, 'statement_date' => $data['statement_date'], 'statement_balance_paise' => $statement, 'book_balance_paise' => $book, 'difference_paise' => $statement - $book],
            'ip_address' => $request->ip()]);

        return back()->with('success', $statement === $book ? 'Bank statement reconciled — book and statement agree.' : 'Reconciliation saved as draft — difference '.Money::format($statement - $book).' needs investigation.');
    }
}

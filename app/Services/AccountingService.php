<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\JournalEntry;
use App\Models\School;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Double-entry accounting. Every posting is balanced (debits == credits)
 * and a demand is NEVER income: only cash actually received is posted.
 */
class AccountingService
{
    public const CASH_ACCOUNT = '1001';
    public const BANK_ACCOUNT = '1002';
    public const FEE_RECEIVABLE = '1101';
    public const ADVANCE_FEE = '2001';
    public const TUITION_INCOME = '4001';
    public const ADMISSION_INCOME = '4002';
    public const OTHER_FEE_INCOME = '4003';
    public const LATE_FEE_INCOME = '4004';
    public const MISC_INCOME = '4005';

    /** Default chart of accounts for a school (seeded by FeeFinanceSeeder). */
    public static function defaultAccounts(): array
    {
        return [
            ['code' => '1001', 'name' => 'Cash in Hand', 'type' => 'asset', 'is_cash' => true],
            ['code' => '1002', 'name' => 'Bank — Current Account', 'type' => 'asset', 'is_bank' => true],
            ['code' => '1003', 'name' => 'Bank — Savings Account', 'type' => 'asset', 'is_bank' => true],
            ['code' => '1101', 'name' => 'Fee Receivable', 'type' => 'asset'],
            ['code' => '2001', 'name' => 'Advance Fee Received', 'type' => 'liability'],
            ['code' => '2101', 'name' => 'Sundry Creditors', 'type' => 'liability'],
            ['code' => '3001', 'name' => 'School Fund / Capital', 'type' => 'equity'],
            ['code' => '4001', 'name' => 'Tuition Fee Income', 'type' => 'income'],
            ['code' => '4002', 'name' => 'Admission Fee Income', 'type' => 'income'],
            ['code' => '4003', 'name' => 'Other Fee Income', 'type' => 'income'],
            ['code' => '4004', 'name' => 'Late Fee Income', 'type' => 'income'],
            ['code' => '4005', 'name' => 'Miscellaneous Income', 'type' => 'income'],
            ['code' => '5001', 'name' => 'Salaries & Wages', 'type' => 'expense'],
            ['code' => '5002', 'name' => 'Utilities (Electricity & Water)', 'type' => 'expense'],
            ['code' => '5003', 'name' => 'Stationery & Printing', 'type' => 'expense'],
            ['code' => '5004', 'name' => 'Repairs & Maintenance', 'type' => 'expense'],
            ['code' => '5005', 'name' => 'Transport & Fuel', 'type' => 'expense'],
            ['code' => '5006', 'name' => 'Miscellaneous Expense', 'type' => 'expense'],
        ];
    }

    public static function accountByCode(string $schoolId, string $code): ?Account
    {
        return Account::where('school_id', $schoolId)->where('code', $code)->first();
    }

    /**
     * Next sequential entry number, e.g. JE-000123 (per school).
     *
     * Concurrency-safe (Phase 7 fix — previously `count() + 1`, so two
     * concurrent posts could mint the same number and only fail on the
     * unique index): the number comes from an atomic increment of a
     * per-school counter row, locked inside the caller's transaction.
     * Must be called inside a DB transaction (postJournal does this).
     * If the counter row does not exist yet it is seeded from the
     * current journal-entry count, so pre-Phase 7 entries keep their
     * numbers and the sequence continues after them.
     */
    public static function nextEntryNo(string $schoolId, string $prefix = 'JE'): string
    {
        $counter = DB::table('journal_counters')->where('school_id', $schoolId)->lockForUpdate()->first();
        if (! $counter) {
            // Seed from the current entry count, then record the number
            // being issued (seed + 1) — NOT the seed itself, or the next
            // call would re-issue the same number.
            $next = JournalEntry::where('school_id', $schoolId)->count() + 1;
            DB::table('journal_counters')->insert([
                'school_id' => $schoolId, 'last_no' => $next,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $next = (int) $counter->last_no + 1;
            DB::table('journal_counters')->where('school_id', $schoolId)->update([
                'last_no' => $next, 'updated_at' => now(),
            ]);
        }

        return $prefix.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Post a balanced journal entry. $lines = [['account_code'=>..,'debit_paise'=>..,'credit_paise'=>..,'narration'=>..], ...].
     * Throws when debits != credits or any account is missing.
     */
    public static function postJournal(
        string $schoolId,
        string $voucherType,
        string $entryDate,
        ?string $narration,
        array $lines,
        ?string $sourceType = null,
        ?string $sourceId = null,
        ?string $createdBy = null,
    ): JournalEntry {
        $debits = 0;
        $credits = 0;
        $resolved = [];
        foreach ($lines as $line) {
            $account = self::accountByCode($schoolId, $line['account_code']);
            if (! $account) {
                throw new InvalidArgumentException("Account {$line['account_code']} does not exist for this school.");
            }
            $d = (int) ($line['debit_paise'] ?? 0);
            $c = (int) ($line['credit_paise'] ?? 0);
            if ($d < 0 || $c < 0 || ($d > 0 && $c > 0)) {
                throw new InvalidArgumentException('Each journal line must have only a debit or only a credit.');
            }
            $debits += $d;
            $credits += $c;
            $resolved[] = ['account_id' => $account->id, 'debit_paise' => $d, 'credit_paise' => $c, 'narration' => $line['narration'] ?? $narration];
        }
        if ($debits === 0 || $debits !== $credits) {
            throw new InvalidArgumentException("Unbalanced journal: debits {$debits} != credits {$credits}.");
        }

        return DB::transaction(function () use ($schoolId, $voucherType, $entryDate, $narration, $resolved, $sourceType, $sourceId, $createdBy) {
            $entry = JournalEntry::create([
                'school_id' => $schoolId,
                'entry_no' => self::nextEntryNo($schoolId),
                'voucher_type' => $voucherType,
                'entry_date' => $entryDate,
                'narration' => $narration,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'status' => 'posted',
                'created_by' => $createdBy,
            ]);
            foreach ($resolved as $line) {
                $entry->lines()->create($line);
            }

            return $entry;
        });
    }

    /** Cash/bank account for a payment method. */
    public static function cashAccountFor(string $schoolId, string $method): Account
    {
        $code = $method === 'cash' ? self::CASH_ACCOUNT : self::BANK_ACCOUNT;

        return self::accountByCode($schoolId, $code)
            ?? throw new InvalidArgumentException("Account {$code} is missing — run the finance seeder.");
    }

    /** Income account for a fee head category. */
    public static function incomeAccountFor(string $category): string
    {
        return match ($category) {
            'tuition', 'monthly' => self::TUITION_INCOME,
            'admission' => self::ADMISSION_INCOME,
            default => self::OTHER_FEE_INCOME,
        };
    }

    /**
     * Post a verified fee payment. Demand money is income; an advance is a
     * liability until it is applied to a demand.
     */
    public static function postFeePayment(FeePayment $payment, array $allocationIncomePaise, int $advancePaise): ?JournalEntry
    {
        if ($payment->amount_paise <= 0) {
            return null;
        }
        $schoolId = $payment->school_id;
        $cash = self::cashAccountFor($schoolId, $payment->method);
        $lines = [['account_code' => $cash->code, 'debit_paise' => (int) $payment->amount_paise]];
        foreach ($allocationIncomePaise as $incomeCode => $paise) {
            if ($paise > 0) {
                $lines[] = ['account_code' => $incomeCode, 'credit_paise' => (int) $paise];
            }
        }
        if ($advancePaise > 0) {
            $lines[] = ['account_code' => self::ADVANCE_FEE, 'credit_paise' => $advancePaise];
        }

        return self::postJournal(
            $schoolId, 'receipt', $payment->paid_at?->toDateString() ?? today()->toDateString(),
            "Fee receipt {$payment->receipt_no} — ".($payment->student?->fullName() ?? ''),
            $lines, FeePayment::class, $payment->id, $payment->verified_by,
        );
    }

    /** Reverse a payment (cancellation / refund): Dr income, Cr cash/bank. */
    public static function reverseFeePayment(FeePayment $payment, int $amountPaise, string $reason): ?JournalEntry
    {
        if ($amountPaise <= 0) {
            return null;
        }
        $schoolId = $payment->school_id;
        $cash = self::cashAccountFor($schoolId, $payment->method);
        $incomeCode = self::TUITION_INCOME;
        // Use the first allocated demand's head category when known.
        $first = $payment->allocations()->with('feeDemand.feeHead')->first();
        if ($first?->feeDemand?->feeHead) {
            $incomeCode = self::incomeAccountFor($first->feeDemand->feeHead->category);
        }

        return self::postJournal(
            $schoolId, 'payment', today()->toDateString(),
            "Reversal — {$reason} (receipt {$payment->receipt_no})",
            [
                ['account_code' => $incomeCode, 'debit_paise' => $amountPaise],
                ['account_code' => $cash->code, 'credit_paise' => $amountPaise],
            ],
            FeePayment::class, $payment->id, auth()->id(),
        );
    }

    /** Post an approved expense payment: Dr expense, Cr cash/bank. */
    public static function postExpensePayment(Expense $expense, string $method): JournalEntry
    {
        $schoolId = $expense->school_id;
        $cash = self::cashAccountFor($schoolId, $method);
        $expenseCode = $expense->category?->account_code ?: '5006';

        return self::postJournal(
            $schoolId, 'payment', $expense->paid_at?->toDateString() ?? today()->toDateString(),
            'Expense: '.($expense->category?->name ?? 'Expense').($expense->vendor_name ? " — {$expense->vendor_name}" : ''),
            [
                ['account_code' => $expenseCode, 'debit_paise' => (int) $expense->amount_paise],
                ['account_code' => $cash->code, 'credit_paise' => (int) $expense->amount_paise],
            ],
            Expense::class, $expense->id, auth()->id(),
        );
    }

    /** Trial balance: every account with debit/credit totals; must balance. */
    public static function trialBalance(School $school, ?string $from = null, ?string $to = null): array
    {
        $rows = [];
        $totalDebit = 0;
        $totalCredit = 0;
        foreach (Account::where('school_id', $school->id)->orderBy('code')->get() as $account) {
            $lines = $account->journalLines()
                ->whereHas('journalEntry', fn ($q) => $q->where('school_id', $school->id)->where('status', 'posted')
                    ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to)));
            $debits = (int) (clone $lines)->sum('debit_paise');
            $credits = (int) (clone $lines)->sum('credit_paise');
            $opening = (int) $account->opening_balance_paise;
            // Opening balance sits on its normal side.
            if (in_array($account->type, ['asset', 'expense'], true)) {
                $debits += $opening;
            } else {
                $credits += $opening;
            }
            $net = $debits - $credits;
            $rows[] = [
                'account' => $account,
                'debit_paise' => max(0, $net),
                'credit_paise' => max(0, -$net),
            ];
            $totalDebit += max(0, $net);
            $totalCredit += max(0, -$net);
        }

        return ['rows' => $rows, 'total_debit_paise' => $totalDebit, 'total_credit_paise' => $totalCredit, 'balanced' => $totalDebit === $totalCredit];
    }

    /** Income minus expenses for a date range. */
    public static function profitAndLoss(School $school, ?string $from = null, ?string $to = null): array
    {
        $sumByType = function (string $type) use ($school, $from, $to) {
            $accountIds = Account::where('school_id', $school->id)->where('type', $type)->pluck('id');
            $lines = \App\Models\JournalLine::whereIn('account_id', $accountIds)
                ->whereHas('journalEntry', fn ($q) => $q->where('school_id', $school->id)->where('status', 'posted')
                    ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to)));
            $debits = (int) (clone $lines)->sum('debit_paise');
            $credits = (int) (clone $lines)->sum('credit_paise');

            return $type === 'income' ? $credits - $debits : $debits - $credits;
        };
        $income = $sumByType('income');
        $expense = $sumByType('expense');

        return ['income_paise' => $income, 'expense_paise' => $expense, 'profit_paise' => $income - $expense];
    }

    /** Balance sheet: assets vs liabilities + equity (incl. current P&L). */
    public static function balanceSheet(School $school, ?string $asOf = null): array
    {
        $balanceByType = function (string $type) use ($school, $asOf) {
            $total = 0;
            foreach (Account::where('school_id', $school->id)->where('type', $type)->get() as $account) {
                $lines = $account->journalLines()->whereHas('journalEntry', fn ($q) => $q->where('school_id', $school->id)->where('status', 'posted')
                    ->when($asOf, fn ($q) => $q->whereDate('entry_date', '<=', $asOf)));
                $debits = (int) (clone $lines)->sum('debit_paise');
                $credits = (int) (clone $lines)->sum('credit_paise');
                // Assets carry a debit balance; liabilities/equity a credit balance.
                $total += in_array($type, ['asset'], true)
                    ? $debits - $credits + (int) $account->opening_balance_paise
                    : $credits - $debits + (int) $account->opening_balance_paise;
            }

            return $total;
        };
        $assets = $balanceByType('asset');
        $liabilities = $balanceByType('liability');
        $equity = $balanceByType('equity');
        $pl = self::profitAndLoss($school, null, $asOf);

        return [
            'assets_paise' => $assets,
            'liabilities_paise' => $liabilities,
            'equity_paise' => $equity,
            'profit_paise' => $pl['profit_paise'],
            'liabilities_equity_paise' => $liabilities + $equity + $pl['profit_paise'],
            'balanced' => $assets === $liabilities + $equity + $pl['profit_paise'],
        ];
    }

    /** Cash flow: cash in/out from receipt & payment vouchers in range. */
    public static function cashFlow(School $school, ?string $from = null, ?string $to = null): array
    {
        $cashIds = Account::where('school_id', $school->id)->where(function ($q) {
            $q->where('is_cash', true)->orWhere('is_bank', true);
        })->pluck('id');
        $lines = \App\Models\JournalLine::whereIn('account_id', $cashIds)
            ->whereHas('journalEntry', fn ($q) => $q->where('school_id', $school->id)->where('status', 'posted')
                ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to)));
        $in = (int) (clone $lines)->sum('debit_paise');
        $out = (int) (clone $lines)->sum('credit_paise');
        $opening = (int) Account::where('school_id', $school->id)->where(function ($q) {
            $q->where('is_cash', true)->orWhere('is_bank', true);
        })->sum('opening_balance_paise');

        return ['in_paise' => $in, 'out_paise' => $out, 'net_paise' => $in - $out, 'opening_paise' => $opening, 'closing_paise' => $opening + $in - $out];
    }

    /** Book balance of a cash/bank account (opening + journal movement). */
    public static function bookBalancePaise(Account $account, ?string $asOf = null): int
    {
        $lines = $account->journalLines()->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')
            ->when($asOf, fn ($q) => $q->whereDate('entry_date', '<=', $asOf)));
        $debits = (int) (clone $lines)->sum('debit_paise');
        $credits = (int) (clone $lines)->sum('credit_paise');

        return (int) $account->opening_balance_paise + $debits - $credits;
    }
}

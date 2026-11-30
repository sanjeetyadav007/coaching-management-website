<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeeDemand;
use App\Models\FeePayment;
use App\Models\FeeReceiptCounter;
use App\Models\FeeRefund;
use App\Models\Student;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Transaction-safe payment processing with idempotency.
 * A receipt number is issued once and never reused — a cancelled payment
 * keeps its (voided) receipt number.
 */
class FeePaymentService
{
    /** Next receipt number for a school, atomically reserved (prefix from settings). */
    public static function nextReceiptNo(string $schoolId): string
    {
        return DB::transaction(function () use ($schoolId) {
            $prefix = \App\Models\SystemSetting::where('school_id', $schoolId)->where('key', 'receipt_prefix')->value('value')
                ?: config('schoolos.default_settings.receipt_prefix', 'RCPT');
            $counter = FeeReceiptCounter::where('school_id', $schoolId)->where('prefix', $prefix)->lockForUpdate()->first();
            if (! $counter) {
                $counter = FeeReceiptCounter::create(['school_id' => $schoolId, 'prefix' => $prefix, 'next_no' => 1]);
            }
            $no = (int) $counter->next_no;
            $counter->increment('next_no');

            return $prefix.'-'.str_pad((string) $no, 6, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Record a payment. $allocations = [['fee_demand_id' => ..., 'amount_paise' => ...], ...].
     * Anything left over becomes an advance. Idempotent on $idempotencyKey:
     * re-submitting the same key returns the original payment, no duplicate.
     */
    public static function recordPayment(array $data, ?string $idempotencyKey, User $user): FeePayment
    {
        if ($idempotencyKey) {
            $existing = FeePayment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        $amountPaise = (int) $data['amount_paise'];
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        $student = Student::findOrFail($data['student_id']);
        if ($student->school_id !== $data['school_id']) {
            throw new InvalidArgumentException('Student belongs to another school.');
        }

        $allocations = $data['allocations'] ?? [];
        $allocatedTotal = 0;
        $demands = [];
        foreach ($allocations as $alloc) {
            $demand = FeeDemand::findOrFail($alloc['fee_demand_id']);
            if ($demand->school_id !== $data['school_id'] || $demand->student_id !== $student->id) {
                throw new InvalidArgumentException('A demand does not belong to this student/school.');
            }
            if (in_array($demand->status, ['waived', 'cancelled'], true)) {
                throw new InvalidArgumentException("Demand {$demand->fee_head} is {$demand->status} and cannot be paid.");
            }
            $paise = (int) $alloc['amount_paise'];
            if ($paise <= 0 || $paise > $demand->outstandingPaise()) {
                throw new InvalidArgumentException("Allocation for {$demand->fee_head} exceeds its outstanding balance.");
            }
            $allocatedTotal += $paise;
            $demands[] = [$demand, $paise];
        }
        if ($allocatedTotal > $amountPaise) {
            throw new InvalidArgumentException('Allocations exceed the payment amount.');
        }
        $advancePaise = $amountPaise - $allocatedTotal;

        return DB::transaction(function () use ($data, $idempotencyKey, $user, $student, $amountPaise, $allocations, $allocatedTotal, $advancePaise, $demands) {
            // Re-check idempotency inside the transaction (concurrent double-submit).
            if ($idempotencyKey) {
                $existing = FeePayment::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }
            }

            $isCheque = ($data['method'] ?? 'cash') === 'cheque';
            $payment = FeePayment::create([
                'school_id' => $data['school_id'],
                'student_id' => $student->id,
                'academic_session_id' => $data['academic_session_id'] ?? $student->academic_session_id,
                'fee_demand_id' => $demands[0][0]->id ?? null,
                'amount_paise' => $amountPaise,
                'method' => $data['method'] ?? 'cash',
                'status' => $isCheque ? 'pending' : 'verified',
                'reference_no' => $data['reference_no'] ?? null,
                'cheque_no' => $data['cheque_no'] ?? null,
                'cheque_date' => $data['cheque_date'] ?? null,
                'gateway_order_id' => $data['gateway_order_id'] ?? null,
                'gateway_payment_id' => $data['gateway_payment_id'] ?? null,
                'idempotency_key' => $idempotencyKey ?? 'pay_'.Str::uuid(),
                'paid_at' => $data['paid_at'] ?? now(),
                'receipt_no' => self::nextReceiptNo($data['school_id']),
                'verified_by' => $isCheque ? null : $user->id,
                'verified_at' => $isCheque ? null : now(),
                'remarks' => $data['remarks'] ?? null,
                'is_advance' => $advancePaise > 0 && $allocatedTotal === 0,
            ]);

            foreach ($demands as [$demand, $paise]) {
                $payment->allocations()->create(['fee_demand_id' => $demand->id, 'amount_paise' => $paise]);
                $demand->refreshStatus();
            }

            $sessionId = $payment->academic_session_id;
            if ($allocatedTotal > 0) {
                LedgerService::append($payment->school_id, $student->id, $sessionId, 'payment', -$allocatedTotal, FeePayment::class, $payment->id, "Payment against fee demands — receipt {$payment->receipt_no}", $user->id);
            }
            if ($advancePaise > 0) {
                LedgerService::append($payment->school_id, $student->id, $sessionId, 'advance', -$advancePaise, FeePayment::class, $payment->id, "Advance payment — receipt {$payment->receipt_no}", $user->id);
            }

            // Accounting: only cash actually received is posted (demands are not income).
            // Split each allocation: the late-fee part is late-fee income, the rest is fee income.
            $incomeByCode = [];
            foreach ($demands as [$demand, $paise]) {
                $latePart = min($paise, (int) $demand->late_fee_paise);
                $feePart = $paise - $latePart;
                if ($feePart > 0) {
                    $code = AccountingService::incomeAccountFor($demand->feeHead?->category ?? 'miscellaneous');
                    $incomeByCode[$code] = ($incomeByCode[$code] ?? 0) + $feePart;
                }
                if ($latePart > 0) {
                    $incomeByCode[AccountingService::LATE_FEE_INCOME] = ($incomeByCode[AccountingService::LATE_FEE_INCOME] ?? 0) + $latePart;
                }
            }
            if ($payment->status === 'verified') {
                AccountingService::postFeePayment($payment, $incomeByCode, $advancePaise);
            }

            AuditLog::create([
                'user_id' => $user->id, 'action' => 'fee_payment.create', 'module' => 'fees',
                'record_type' => FeePayment::class, 'record_id' => $payment->id,
                'new_values' => ['receipt_no' => $payment->receipt_no, 'amount_paise' => $amountPaise, 'method' => $payment->method],
                'ip_address' => request()->ip(),
            ]);

            // Phase 6: payment successful → receipt notification via the
            // notification rules (in-app + email; delivery logged).
            \App\Services\NotificationRuleEngine::handle('payment.successful', [
                'school' => $student->school, 'student' => $student,
                'student_name' => $student->fullName(),
                'amount' => Money::format($amountPaise), 'receipt_no' => $payment->receipt_no,
            ]);

            return $payment;
        });
    }

    /** Mark a pending (cheque) payment verified; posts the accounting entry. */
    public static function verifyPayment(FeePayment $payment, User $user): FeePayment
    {
        if ($payment->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending payment can be verified.');
        }

        return DB::transaction(function () use ($payment, $user) {
            $payment->update(['status' => 'verified', 'verified_by' => $user->id, 'verified_at' => now()]);
            $incomeByCode = [];
            foreach ($payment->allocations()->with('feeDemand.feeHead')->get() as $alloc) {
                $paise = (int) $alloc->amount_paise;
                $latePart = min($paise, (int) $alloc->feeDemand->late_fee_paise);
                $feePart = $paise - $latePart;
                if ($feePart > 0) {
                    $code = AccountingService::incomeAccountFor($alloc->feeDemand->feeHead?->category ?? 'miscellaneous');
                    $incomeByCode[$code] = ($incomeByCode[$code] ?? 0) + $feePart;
                }
                if ($latePart > 0) {
                    $incomeByCode[AccountingService::LATE_FEE_INCOME] = ($incomeByCode[AccountingService::LATE_FEE_INCOME] ?? 0) + $latePart;
                }
            }
            $advance = $payment->is_advance ? (int) $payment->amount_paise : (int) $payment->amount_paise - array_sum($incomeByCode);
            AccountingService::postFeePayment($payment, $incomeByCode, max(0, $advance));
            AuditLog::create(['user_id' => $user->id, 'action' => 'fee_payment.verify', 'module' => 'fees', 'record_type' => FeePayment::class, 'record_id' => $payment->id]);

            return $payment;
        });
    }

    /** Cancel (void) a verified payment. Receipt number is kept, never reused. */
    public static function cancelPayment(FeePayment $payment, User $user, ?string $reason = null): FeePayment
    {
        if ($payment->status === 'cancelled') {
            return $payment;
        }
        if ($payment->status === 'refunded') {
            throw new InvalidArgumentException('A refunded payment cannot be cancelled.');
        }

        return DB::transaction(function () use ($payment, $user, $reason) {
            $allocated = (int) $payment->allocations()->sum('amount_paise');
            $advance = (int) $payment->amount_paise - $allocated;
            $payment->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $user->id]);
            foreach ($payment->allocations()->with('feeDemand')->get() as $alloc) {
                $alloc->feeDemand->refreshStatus();
            }
            $sessionId = $payment->academic_session_id;
            if ($allocated > 0) {
                LedgerService::append($payment->school_id, $payment->student_id, $sessionId, 'adjustment', $allocated, FeePayment::class, $payment->id, "Payment cancelled — receipt {$payment->receipt_no} voided".($reason ? ": {$reason}" : ''), $user->id);
            }
            if ($advance > 0) {
                LedgerService::append($payment->school_id, $payment->student_id, $sessionId, 'adjustment', $advance, FeePayment::class, $payment->id, "Advance cancelled — receipt {$payment->receipt_no} voided", $user->id);
            }
            AccountingService::reverseFeePayment($payment, (int) $payment->amount_paise, 'Cancellation of receipt '.$payment->receipt_no);
            AuditLog::create(['user_id' => $user->id, 'action' => 'fee_payment.cancel', 'module' => 'fees', 'record_type' => FeePayment::class, 'record_id' => $payment->id, 'new_values' => ['reason' => $reason]]);

            return $payment;
        });
    }

    /** Request a refund (pending approval). */
    public static function requestRefund(FeePayment $payment, int $amountPaise, string $reason, User $user): FeeRefund
    {
        if (! in_array($payment->status, ['verified'], true)) {
            throw new InvalidArgumentException('Only a verified payment can be refunded.');
        }
        $alreadyRefunded = (int) $payment->refunds()->whereIn('status', ['approved', 'processed'])->sum('amount_paise');
        if ($amountPaise <= 0 || $amountPaise > (int) $payment->amount_paise - $alreadyRefunded) {
            throw new InvalidArgumentException('Refund amount exceeds the refundable balance of this payment.');
        }

        return FeeRefund::create([
            'school_id' => $payment->school_id,
            'fee_payment_id' => $payment->id,
            'student_id' => $payment->student_id,
            'academic_session_id' => $payment->academic_session_id,
            'amount_paise' => $amountPaise,
            'reason' => $reason,
            'status' => 'pending',
            'requested_by' => $user->id,
        ]);
    }

    /** Approve + process a refund. Approver must differ from the requester. */
    public static function processRefund(FeeRefund $refund, User $approver, ?string $gatewayRefundId = null): FeeRefund
    {
        if ($refund->requested_by === $approver->id) {
            throw new InvalidArgumentException('A refund cannot be approved by the person who requested it.');
        }
        if ($refund->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending refund can be processed.');
        }

        return DB::transaction(function () use ($refund, $approver, $gatewayRefundId) {
            $refund->update(['status' => 'processed', 'approved_by' => $approver->id, 'processed_at' => now(), 'gateway_refund_id' => $gatewayRefundId]);
            $payment = $refund->payment;
            $totalRefunded = (int) $payment->refunds()->whereIn('status', ['approved', 'processed'])->sum('amount_paise');
            if ($totalRefunded >= (int) $payment->amount_paise) {
                $payment->update(['status' => 'refunded']);
            }
            LedgerService::append($refund->school_id, $refund->student_id, $refund->academic_session_id, 'refund', (int) $refund->amount_paise, FeeRefund::class, $refund->id, "Refund — receipt {$payment->receipt_no}", $approver->id);
            AccountingService::reverseFeePayment($payment, (int) $refund->amount_paise, 'Refund of receipt '.$payment->receipt_no);
            AuditLog::create(['user_id' => $approver->id, 'action' => 'fee_refund.process', 'module' => 'fees', 'record_type' => FeeRefund::class, 'record_id' => $refund->id, 'new_values' => ['amount_paise' => $refund->amount_paise]]);
            self::notifyParents($payment->student, "Refund processed — ".Money::format((int) $refund->amount_paise)." (Receipt {$payment->receipt_no})");

            return $refund;
        });
    }

    /** Apply an unallocated advance payment to outstanding demands (oldest first). */
    public static function applyAdvance(FeePayment $payment, User $user): int
    {
        if (! $payment->is_advance && (int) $payment->amount_paise - (int) $payment->allocations()->sum('amount_paise') <= 0) {
            return 0;
        }
        $remaining = (int) $payment->amount_paise - (int) $payment->allocations()->sum('amount_paise');
        if ($remaining <= 0) {
            return 0;
        }
        $applied = 0;
        $demands = FeeDemand::where('student_id', $payment->student_id)
            ->where('academic_session_id', $payment->academic_session_id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('due_date')->get();

        return DB::transaction(function () use ($payment, $user, $demands, $remaining, &$applied) {
            $left = $remaining;
            foreach ($demands as $demand) {
                if ($left <= 0) {
                    break;
                }
                $take = min($left, $demand->outstandingPaise());
                if ($take <= 0) {
                    continue;
                }
                $payment->allocations()->create(['fee_demand_id' => $demand->id, 'amount_paise' => $take]);
                $demand->refreshStatus();
                $left -= $take;
                $applied += $take;
            }
            if ($applied > 0) {
                LedgerService::append($payment->school_id, $payment->student_id, $payment->academic_session_id, 'payment', -$applied, FeePayment::class, $payment->id, "Advance applied to fee demands — receipt {$payment->receipt_no}", $user->id);
                LedgerService::append($payment->school_id, $payment->student_id, $payment->academic_session_id, 'advance', $applied, FeePayment::class, $payment->id, "Advance consumed — receipt {$payment->receipt_no}", $user->id);
                $payment->update(['is_advance' => $left > 0]);
                // Move the liability to income: Dr Advance Fee Received, Cr Fee Income.
                AccountingService::postJournal(
                    $payment->school_id, 'journal', today()->toDateString(),
                    "Advance applied — receipt {$payment->receipt_no}",
                    [
                        ['account_code' => AccountingService::ADVANCE_FEE, 'debit_paise' => $applied],
                        ['account_code' => AccountingService::TUITION_INCOME, 'credit_paise' => $applied],
                    ],
                    FeePayment::class, $payment->id, $user->id,
                );
            }

            return $applied;
        });
    }

    /** In-app notification to every parent/guardian user linked to the student. */
    public static function notifyParents(Student $student, string $body): void
    {
        // Phase 6: routed through NotificationService so the attempt is
        // delivery-logged and the parent's channel preferences are honoured.
        NotificationService::notifyParents($student, 'fee', 'Fee update — '.$student->fullName(), $body);
    }
}

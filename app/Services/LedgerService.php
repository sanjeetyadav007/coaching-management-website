<?php

namespace App\Services;

use App\Models\FeeLedgerEntry;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Student fee ledger: every entry is a signed paise amount
 * (+ charge, - credit) with a running balance. All figures are computed
 * from real records, never hardcoded.
 */
class LedgerService
{
    /** Append an entry and maintain the running balance. Returns the entry. */
    public static function append(
        string $schoolId,
        string $studentId,
        ?string $sessionId,
        string $type,
        int $amountPaise,
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?string $narration = null,
        ?string $createdBy = null,
    ): FeeLedgerEntry {
        return DB::transaction(function () use ($schoolId, $studentId, $sessionId, $type, $amountPaise, $referenceType, $referenceId, $narration, $createdBy) {
            $last = FeeLedgerEntry::where('student_id', $studentId)
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->latest('created_at')->latest('id')->first();

            $balance = (int) ($last?->balance_paise ?? 0) + $amountPaise;

            return FeeLedgerEntry::create([
                'school_id' => $schoolId,
                'student_id' => $studentId,
                'academic_session_id' => $sessionId,
                'entry_type' => $type,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'amount_paise' => $amountPaise,
                'balance_paise' => $balance,
                'narration' => $narration,
                'created_by' => $createdBy,
            ]);
        });
    }

    /** Full ledger for one student (+ optional session) with computed totals. */
    public static function ledgerFor(Student $student, ?string $sessionId = null): array
    {
        $entries = FeeLedgerEntry::where('student_id', $student->id)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->orderBy('created_at')->orderBy('id')->get();

        $sum = fn (string $type) => (int) $entries->where('entry_type', $type)->sum('amount_paise');

        $demanded = $sum('demand');
        $paid = -$sum('payment');
        $concessions = -$sum('concession');
        $lateFees = $sum('late_fee');
        $refunds = $sum('refund');
        $advances = -$sum('advance');
        $adjustments = $sum('adjustment');
        $closing = (int) $entries->sum('amount_paise');

        return [
            'entries' => $entries,
            'opening_paise' => 0,
            'demanded_paise' => $demanded,
            'paid_paise' => $paid,
            'concession_paise' => $concessions,
            'late_fee_paise' => $lateFees,
            'refund_paise' => $refunds,
            'advance_paise' => $advances,
            'adjustment_paise' => $adjustments,
            'outstanding_paise' => $closing,
            'closing_paise' => $closing,
        ];
    }

    /** Outstanding balance (paise) for a student in a session. */
    public static function outstandingPaise(string $studentId, ?string $sessionId = null): int
    {
        return (int) FeeLedgerEntry::where('student_id', $studentId)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->sum('amount_paise');
    }
}

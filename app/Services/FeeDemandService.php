<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\FeeConcession;
use App\Models\FeeDemand;
use App\Models\FeeStructure;
use App\Models\School;
use App\Models\Student;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Monthly fee demand generation. Duplicate-proof: a unique DB constraint
 * on (school, student, fee head, billing period, installment) backs the
 * firstOrCreate logic, so a second generation run is a no-op.
 */
class FeeDemandService
{
    /** Months (1-12) in which a plan generates a demand. */
    public static function planMonths(string $plan, AcademicSession $session): array
    {
        $startMonth = (int) Carbon::parse($session->start_date)->month;

        return match ($plan) {
            'monthly' => range(1, 12),
            'quarterly' => [1, 4, 7, 10],
            'half-yearly' => [$startMonth, ($startMonth + 5 - 1) % 12 + 1],
            'annual', 'one-time' => [$startMonth],
            default => range(1, 12), // custom: driven by installment due dates
        };
    }

    /** Most specific active structure for a student + head + session. */
    public static function resolveStructure(Student $student, string $feeHeadId, string $sessionId): ?FeeStructure
    {
        $structures = FeeStructure::where('academic_session_id', $sessionId)
            ->where('fee_head_id', $feeHeadId)
            ->where('is_active', true)
            ->where(function ($q) use ($student) {
                $q->whereNull('student_id')->whereNull('section_id')->whereNull('class_id')
                    ->orWhere('student_id', $student->id)
                    ->orWhere('section_id', $student->section_id)
                    ->orWhere('class_id', $student->class_id);
            })
            ->where('school_id', $student->school_id)
            ->get();

        return $structures->sortByDesc(fn (FeeStructure $s) => $s->specificity())->first();
    }

    /**
     * Generate demands for one school + session + billing month (YYYY-MM).
     * Returns ['created' => n, 'skipped' => n].
     */
    public static function generateForMonth(School $school, AcademicSession $session, string $yearMonth, ?string $byUserId = null): array
    {
        $month = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $created = 0;
        $skipped = 0;

        $students = Student::where('school_id', $school->id)
            ->where('academic_session_id', $session->id)
            ->where('status', 'active')
            ->get();

        $structures = FeeStructure::with(['feeHead', 'installments'])
            ->where('school_id', $school->id)
            ->where('academic_session_id', $session->id)
            ->where('is_active', true)
            ->get()
            ->groupBy('fee_head_id');

        foreach ($students as $student) {
            foreach ($structures as $headStructures) {
                $structure = $headStructures->sortByDesc(fn (FeeStructure $s) => $s->specificity())
                    ->firstWhere(fn (FeeStructure $s) => self::appliesTo($s, $student));
                if (! $structure) {
                    continue;
                }
                foreach (self::demandsForStructure($structure, $month) as $demandData) {
                    $result = self::createDemandOnce($school, $session, $student, $structure, $demandData, $byUserId);
                    $result ? $created++ : $skipped++;
                }
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** Does this structure apply to this student (specificity match)? */
    public static function appliesTo(FeeStructure $structure, Student $student): bool
    {
        if ($structure->student_id) {
            return $structure->student_id === $student->id;
        }
        if ($structure->section_id) {
            return $structure->section_id === $student->section_id;
        }
        if ($structure->class_id) {
            return $structure->class_id === $student->class_id;
        }

        return true; // school-wide
    }

    /** Demand rows (amount/due/installment) a structure yields for one month. */
    public static function demandsForStructure(FeeStructure $structure, Carbon $month): array
    {
        $monthNo = (int) $month->month;
        $rows = [];

        if ($structure->plan === 'custom') {
            foreach ($structure->installments as $inst) {
                if ((int) $inst->due_date->month === $monthNo && (int) $inst->due_date->year === (int) $month->year) {
                    $rows[] = [
                        'installment_no' => $inst->installment_no,
                        'amount_paise' => (int) $inst->amount_paise,
                        'due_date' => $inst->due_date->toDateString(),
                    ];
                }
            }

            return $rows;
        }

        if (! in_array($monthNo, self::planMonths($structure->plan, $structure->academicSession), true)) {
            return [];
        }

        $dueDay = $structure->due_day ?? 10;
        $dueDate = $month->copy()->day(min($dueDay, $month->daysInMonth));
        if ($structure->first_due_date && $structure->plan !== 'monthly') {
            $dueDate = Carbon::parse($structure->first_due_date);
        }

        $rows[] = ['installment_no' => 1, 'amount_paise' => (int) $structure->amount_paise, 'due_date' => $dueDate->toDateString()];

        return $rows;
    }

    /** Create one demand unless it already exists (unique key). Returns true if created. */
    public static function createDemandOnce(School $school, AcademicSession $session, Student $student, FeeStructure $structure, array $demandData, ?string $byUserId = null): bool
    {
        $billingPeriod = $demandData['billing_period'] ?? Carbon::parse($demandData['due_date'])->format('Y-m');
        $headName = $structure->feeHead->name;
        $amountPaise = (int) $demandData['amount_paise'];

        // Approved concessions for this student (head-specific first, else any-head).
        $concessionPaise = self::concessionFor($student, $session, $structure->fee_head_id, $amountPaise);

        try {
            $demand = null;
            DB::transaction(function () use ($school, $session, $student, $structure, $demandData, $billingPeriod, $headName, $amountPaise, $concessionPaise, $byUserId, &$demand) {
                $demand = FeeDemand::firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => $student->id,
                        'fee_head' => $headName,
                        'billing_period' => $billingPeriod,
                        'installment_no' => $demandData['installment_no'],
                    ],
                    [
                        'academic_session_id' => $session->id,
                        'fee_head_id' => $structure->fee_head_id,
                        'fee_structure_id' => $structure->id,
                        'billing_month' => Carbon::parse($billingPeriod.'-01')->toDateString(),
                        'amount_paise' => $amountPaise,
                        'concession_paise' => $concessionPaise,
                        'due_date' => $demandData['due_date'],
                        'status' => 'unpaid',
                    ]
                );
                if (! $demand->wasRecentlyCreated) {
                    return;
                }
                LedgerService::append($school->id, $student->id, $session->id, 'demand', $amountPaise, FeeDemand::class, $demand->id, "Fee demand — {$headName} ({$billingPeriod})", $byUserId);
                if ($concessionPaise > 0) {
                    LedgerService::append($school->id, $student->id, $session->id, 'concession', -$concessionPaise, FeeDemand::class, $demand->id, "Concession applied — {$headName} ({$billingPeriod})", $byUserId);
                }
            });

            return (bool) $demand?->wasRecentlyCreated;
        } catch (QueryException $e) {
            // Unique-constraint race: another run created it first — a no-op.
            if (str_contains($e->getMessage(), 'UNIQUE') || $e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    /** Total approved concession discount (paise) for a demand amount. */
    public static function concessionFor(Student $student, AcademicSession $session, string $feeHeadId, int $amountPaise): int
    {
        $today = today();
        $concessions = FeeConcession::where('student_id', $student->id)
            ->where('academic_session_id', $session->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($feeHeadId) {
                $q->where('fee_head_id', $feeHeadId)->orWhereNull('fee_head_id');
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $today);
            })
            ->get();

        $total = 0;
        foreach ($concessions as $concession) {
            $total += $concession->discountFor($amountPaise - $total);
        }

        return min($total, $amountPaise);
    }

    /** Late-fee rule for one demand, as of a date (paise). Never exceeds the net demand. */
    public static function lateFeeFor(FeeDemand $demand, ?Carbon $asOf = null): int
    {
        $asOf ??= Carbon::today();
        if (! in_array($demand->status, ['unpaid', 'partial'], true) || ! $demand->due_date) {
            return 0;
        }
        $structure = $demand->feeStructure;
        if (! $structure || $structure->late_fee_type === 'none') {
            return 0;
        }
        $daysOverdue = (int) $demand->due_date->copy()->startOfDay()->diffInDays($asOf->copy()->startOfDay(), false);
        $daysOverdue -= (int) $structure->grace_days;
        if ($daysOverdue <= 0) {
            return 0;
        }
        $outstanding = $demand->outstandingPaise();
        $late = match ($structure->late_fee_type) {
            'flat' => (int) $structure->late_fee_amount_paise,
            'per_day' => (int) $structure->late_fee_amount_paise * $daysOverdue,
            'percentage' => Money::percentOf($outstanding, (float) $structure->late_fee_percent),
            default => 0,
        };

        return max(0, min($late, $outstanding));
    }

    /** Apply (or refresh) late fees on all overdue demands. Returns demands updated. */
    public static function applyLateFees(School $school, AcademicSession $session, ?Carbon $asOf = null, ?string $byUserId = null): int
    {
        $asOf ??= Carbon::today();
        $updated = 0;
        $demands = FeeDemand::where('school_id', $school->id)
            ->where('academic_session_id', $session->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereDate('due_date', '<', $asOf->toDateString())
            ->with('feeStructure')
            ->get();

        foreach ($demands as $demand) {
            $late = self::lateFeeFor($demand, $asOf);
            if ($late === (int) $demand->late_fee_paise) {
                continue;
            }
            $delta = $late - (int) $demand->late_fee_paise;
            $demand->late_fee_paise = $late;
            $demand->save();
            if ($delta > 0) {
                LedgerService::append($school->id, $demand->student_id, $session->id, 'late_fee', $delta, FeeDemand::class, $demand->id, "Late fee — {$demand->fee_head} ({$demand->billing_period})", $byUserId);
            }
            $updated++;
        }

        return $updated;
    }
}

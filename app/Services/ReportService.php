<?php

namespace App\Services;

use App\Models\FeeConcession;
use App\Models\FeeDemand;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Financial reporting — every figure is a live query against the ledger,
 * demands and payments; reports and the student ledger must agree.
 */
class ReportService
{
    /** Shared filter scope for payment queries. */
    public static function paymentQuery(School $school, array $filters = [])
    {
        return FeePayment::query()
            ->where('fee_payments.school_id', $school->id)
            ->where('fee_payments.status', 'verified')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('fee_payments.academic_session_id', $v))
            ->when($filters['method'] ?? null, fn ($q, $v) => $q->where('fee_payments.method', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '<=', $v))
            ->when($filters['month'] ?? null, function ($q, $v) {
                [$y, $m] = explode('-', $v);
                $q->whereYear('fee_payments.paid_at', $y)->whereMonth('fee_payments.paid_at', $m);
            })
            ->when($filters['class_id'] ?? null, function ($q, $v) {
                $q->whereIn('fee_payments.student_id', Student::where('class_id', $v)->pluck('id'));
            })
            ->when($filters['section_id'] ?? null, function ($q, $v) {
                $q->whereIn('fee_payments.student_id', Student::where('section_id', $v)->pluck('id'));
            });
    }

    public static function collection(School $school, array $filters = []): array
    {
        $q = self::paymentQuery($school, $filters);
        $rows = (clone $q)->with('student')->orderByDesc('paid_at')->paginate(25)->withQueryString();
        $total = (int) (clone $q)->sum('amount_paise');
        $byMethod = (clone $q)->selectRaw('method, SUM(amount_paise) as total_paise, COUNT(*) as n')->groupBy('method')->get();
        $byDay = (clone $q)->selectRaw('DATE(paid_at) as day, SUM(amount_paise) as total_paise')->groupBy('day')->orderBy('day')->get();

        return ['rows' => $rows, 'total_paise' => $total, 'by_method' => $byMethod, 'by_day' => $byDay];
    }

    public static function byHead(School $school, array $filters = []): array
    {
        $rows = DB::table('fee_payment_allocations')
            ->join('fee_payments', 'fee_payment_allocations.fee_payment_id', '=', 'fee_payments.id')
            ->join('fee_demands', 'fee_payment_allocations.fee_demand_id', '=', 'fee_demands.id')
            ->where('fee_payments.school_id', $school->id)
            ->where('fee_payments.status', 'verified')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('fee_demands.academic_session_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '<=', $v))
            ->selectRaw('fee_demands.fee_head as head, SUM(fee_payment_allocations.amount_paise) as total_paise, COUNT(DISTINCT fee_payments.id) as payments')
            ->groupBy('fee_demands.fee_head')->orderByDesc('total_paise')->get();

        return ['rows' => $rows, 'total_paise' => (int) $rows->sum('total_paise')];
    }

    public static function byClass(School $school, array $filters = []): array
    {
        $rows = DB::table('fee_payments')
            ->join('students', 'fee_payments.student_id', '=', 'students.id')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->where('fee_payments.school_id', $school->id)
            ->where('fee_payments.status', 'verified')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('fee_payments.academic_session_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('fee_payments.paid_at', '<=', $v))
            ->selectRaw('COALESCE(classes.name, ?) as class_name, SUM(fee_payments.amount_paise) as total_paise, COUNT(*) as payments', ['—'])
            ->groupBy('classes.name')->orderBy('classes.name')->get();

        return ['rows' => $rows, 'total_paise' => (int) $rows->sum('total_paise')];
    }

    /** Outstanding per student, computed from demands minus allocations (matches the ledger). */
    public static function outstanding(School $school, array $filters = []): array
    {
        $demands = FeeDemand::where('school_id', $school->id)
            ->whereNotIn('status', ['waived', 'cancelled'])
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->whereIn('student_id', Student::where('class_id', $v)->pluck('id')))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->whereIn('student_id', Student::where('section_id', $v)->pluck('id')))
            ->with('student')
            ->get();

        $perStudent = [];
        foreach ($demands as $demand) {
            $id = $demand->student_id;
            $perStudent[$id] ??= ['student' => $demand->student, 'demanded_paise' => 0, 'paid_paise' => 0, 'outstanding_paise' => 0, 'overdue_paise' => 0];
            $perStudent[$id]['demanded_paise'] += $demand->netAmountPaise();
            $perStudent[$id]['paid_paise'] += $demand->allocatedPaise();
            $out = $demand->outstandingPaise();
            $perStudent[$id]['outstanding_paise'] += $out;
            if ($demand->due_date && $demand->due_date->isPast()) {
                $perStudent[$id]['overdue_paise'] += $out;
            }
        }
        $rows = collect(array_values($perStudent))
            ->filter(fn ($r) => $r['outstanding_paise'] > 0)
            ->sortByDesc('outstanding_paise')->values();

        return ['rows' => $rows, 'total_outstanding_paise' => (int) $rows->sum('outstanding_paise'), 'students_count' => $rows->count()];
    }

    /** Defaulters: outstanding and past due date. */
    public static function defaulters(School $school, array $filters = []): array
    {
        $all = self::outstanding($school, $filters);
        $rows = $all['rows']->filter(fn ($r) => $r['overdue_paise'] > 0)->values();

        return ['rows' => $rows, 'total_overdue_paise' => (int) $rows->sum('overdue_paise'), 'students_count' => $rows->count()];
    }

    public static function concessions(School $school, array $filters = [])
    {
        return FeeConcession::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['student', 'feeHead'])
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
    }

    public static function refunds(School $school, array $filters = [])
    {
        return FeeRefund::where('school_id', $school->id)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['student', 'payment'])
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
    }

    public static function lateFees(School $school, array $filters = []): array
    {
        $rows = FeeDemand::where('school_id', $school->id)
            ->where('late_fee_paise', '>', 0)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->with('student')->orderByDesc('late_fee_paise')->paginate(25)->withQueryString();
        $total = (int) FeeDemand::where('school_id', $school->id)->where('late_fee_paise', '>', 0)
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->sum('late_fee_paise');

        return ['rows' => $rows, 'total_paise' => $total];
    }

    public static function advances(School $school, array $filters = []): array
    {
        $rows = FeePayment::where('school_id', $school->id)
            ->where('status', 'verified')
            ->when($filters['academic_session_id'] ?? null, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->with(['student', 'allocations'])
            ->orderByDesc('paid_at')->get()
            ->filter(function (FeePayment $p) {
                return (int) $p->amount_paise - (int) $p->allocations->sum('amount_paise') > 0;
            })
            ->map(function (FeePayment $p) {
                $p->unapplied_paise = (int) $p->amount_paise - (int) $p->allocations->sum('amount_paise');

                return $p;
            })->values();

        return ['rows' => $rows, 'total_paise' => (int) $rows->sum('unapplied_paise')];
    }

    /** Fee-head totals still demanded (unpaid) — for the dashboard. */
    public static function demandedByHead(School $school, ?string $sessionId = null)
    {
        return FeeDemand::where('school_id', $school->id)
            ->whereNotIn('status', ['waived', 'cancelled'])
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->selectRaw('fee_head, SUM(amount_paise - concession_paise + late_fee_paise) as total_paise')
            ->groupBy('fee_head')->get();
    }
}

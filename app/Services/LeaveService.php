<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Leave management: balances, requests, approval deducts the balance. */
class LeaveService
{
    public static function balanceFor(Employee $employee, LeaveType $type, ?string $year = null): LeaveBalance
    {
        $year ??= (string) now()->year;

        return LeaveBalance::firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['allocated_days' => $type->days_per_year, 'used_days' => 0]
        );
    }

    public static function remainingDays(Employee $employee, LeaveType $type, ?string $year = null): float
    {
        $balance = self::balanceFor($employee, $type, $year);

        return max(0, (float) $balance->allocated_days - (float) $balance->used_days);
    }

    public static function requestLeave(Employee $employee, LeaveType $type, string $start, string $end, string $reason): LeaveRequest
    {
        $days = (float) now()->parse($start)->diffInDays(now()->parse($end)) + 1;
        if ($days <= 0) {
            throw new InvalidArgumentException('End date must be on or after the start date.');
        }
        if ($type->is_paid && self::remainingDays($employee, $type, now()->parse($start)->format('Y')) < $days) {
            throw new InvalidArgumentException("Insufficient {$type->name} balance ({$days} days requested).");
        }

        return LeaveRequest::create([
            'employee_id' => $employee->id, 'leave_type_id' => $type->id,
            'start_date' => $start, 'end_date' => $end, 'days' => $days, 'reason' => $reason, 'status' => 'pending',
        ]);
    }

    /** Approve deducts the balance; reject leaves it untouched. */
    public static function reviewLeave(LeaveRequest $request, bool $approve, User $reviewer, ?string $notes = null): LeaveRequest
    {
        if ($request->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending leave request can be reviewed.');
        }

        return DB::transaction(function () use ($request, $approve, $reviewer, $notes) {
            if ($approve) {
                $balance = self::balanceFor($request->employee, $request->leaveType, $request->start_date->format('Y'));
                if ($request->leaveType->is_paid && (float) $balance->allocated_days - (float) $balance->used_days < (float) $request->days) {
                    throw new InvalidArgumentException('Insufficient leave balance to approve this request.');
                }
                if ($request->leaveType->is_paid) {
                    $balance->increment('used_days', (float) $request->days);
                }
            }
            $request->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_notes' => $notes]);

            return $request->fresh();
        });
    }
}

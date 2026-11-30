<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeeConcession;
use App\Models\User;
use InvalidArgumentException;

/**
 * Concession / scholarship approval workflow.
 * A concession may never be approved by the user who requested it.
 */
class ConcessionService
{
    public static function request(array $data, User $requester): FeeConcession
    {
        $concession = FeeConcession::create([
            'school_id' => $data['school_id'],
            'student_id' => $data['student_id'],
            'academic_session_id' => $data['academic_session_id'],
            'fee_head_id' => $data['fee_head_id'] ?? null,
            'type' => $data['type'],
            'percent' => $data['type'] === 'percentage' ? $data['percent'] : null,
            'amount_paise' => $data['type'] === 'percentage' ? 0 : (int) ($data['amount_paise'] ?? 0),
            'status' => 'pending',
            'reason' => $data['reason'] ?? null,
            'requested_by' => $requester->id,
            'valid_from' => $data['valid_from'] ?? null,
            'valid_to' => $data['valid_to'] ?? null,
        ]);
        AuditLog::create(['user_id' => $requester->id, 'action' => 'fee_concession.request', 'module' => 'fees',
            'record_type' => FeeConcession::class, 'record_id' => $concession->id,
            'new_values' => ['student_id' => $concession->student_id, 'type' => $concession->type, 'percent' => $concession->percent, 'amount_paise' => $concession->amount_paise]]);

        return $concession;
    }

    public static function approve(FeeConcession $concession, User $approver): FeeConcession
    {
        if ($concession->requested_by === $approver->id) {
            throw new InvalidArgumentException('A concession cannot be approved by the person who requested it.');
        }
        if ($concession->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending concession can be approved.');
        }
        $concession->update(['status' => 'approved', 'approved_by' => $approver->id, 'approved_at' => now()]);
        AuditLog::create(['user_id' => $approver->id, 'action' => 'fee_concession.approve', 'module' => 'fees', 'record_type' => FeeConcession::class, 'record_id' => $concession->id]);

        return $concession;
    }

    public static function reject(FeeConcession $concession, User $approver): FeeConcession
    {
        if ($concession->requested_by === $approver->id) {
            throw new InvalidArgumentException('A concession cannot be rejected by the person who requested it.');
        }
        if ($concession->status !== 'pending') {
            throw new InvalidArgumentException('Only a pending concession can be rejected.');
        }
        $concession->update(['status' => 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()]);
        AuditLog::create(['user_id' => $approver->id, 'action' => 'fee_concession.reject', 'module' => 'fees', 'record_type' => FeeConcession::class, 'record_id' => $concession->id]);

        return $concession;
    }
}

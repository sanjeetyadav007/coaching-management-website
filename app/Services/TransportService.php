<?php

namespace App\Services;

use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\Student;
use App\Models\TransportAllocation;
use App\Models\TransportRoute;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Transport allocation: vehicle capacity is enforced. Where a route carries
 * a fee, a Phase 4 transport-fee demand is raised (once per student /
 * session / period) — the fee engine is reused, not duplicated.
 */
class TransportService
{
    public static function allocate(Student $student, TransportRoute $route, ?string $stopId, ?string $sessionId): TransportAllocation
    {
        return DB::transaction(function () use ($student, $route, $stopId, $sessionId) {
            $vehicle = $route->vehicle;
            if ($vehicle) {
                $used = TransportAllocation::where('vehicle_id', $vehicle->id)->where('status', 'active')->count();
                if ($used >= (int) $vehicle->capacity) {
                    throw new InvalidArgumentException("Vehicle {$vehicle->registration_no} is at full capacity ({$vehicle->capacity}).");
                }
            }
            $allocation = TransportAllocation::updateOrCreate(
                ['student_id' => $student->id, 'academic_session_id' => $sessionId, 'transport_route_id' => $route->id],
                ['route_stop_id' => $stopId, 'vehicle_id' => $vehicle?->id, 'status' => 'active']
            );
            if ((int) $route->fee_paise > 0) {
                self::raiseTransportFeeDemand($student, $route, $sessionId);
            }

            return $allocation;
        });
    }

    protected static function raiseTransportFeeDemand(Student $student, TransportRoute $route, ?string $sessionId): void
    {
        $head = FeeHead::firstOrCreate(
            ['school_id' => $route->school_id, 'code' => 'TRANSPORT'],
            ['name' => 'Transport Fee', 'category' => 'transport', 'description' => 'Transport fee.', 'is_active' => true]
        );
        $period = now()->format('Y-m');
        $exists = FeeDemand::where('school_id', $route->school_id)->where('student_id', $student->id)
            ->where('fee_head_id', $head->id)->where('billing_period', $period)->exists();
        if ($exists) {
            return;
        }
        $demand = FeeDemand::create([
            'school_id' => $route->school_id, 'student_id' => $student->id, 'academic_session_id' => $sessionId,
            'fee_head' => $head->name, 'fee_head_id' => $head->id, 'installment_no' => 0,
            'billing_period' => $period, 'amount_paise' => (int) $route->fee_paise,
            'due_date' => today()->addDays(15)->toDateString(), 'status' => 'unpaid',
            'notes' => "Transport fee — route {$route->name}.",
        ]);
        LedgerService::append($route->school_id, $student->id, $sessionId, 'demand', (int) $route->fee_paise,
            FeeDemand::class, $demand->id, "Transport fee — route {$route->name}");
    }
}

<?php

namespace App\Services;

use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Hostel allocation: a bed can never be over-allocated; room capacity is enforced. */
class HostelService
{
    public static function allocate(Student $student, HostelBed $bed, ?string $sessionId, User $user): HostelAllocation
    {
        return DB::transaction(function () use ($student, $bed, $sessionId, $user) {
            $bed = HostelBed::where('id', $bed->id)->lockForUpdate()->firstOrFail();
            if ($bed->status !== 'vacant' || $bed->student_id !== null) {
                throw new InvalidArgumentException("Bed {$bed->bed_no} is not vacant.");
            }
            $room = $bed->room;
            $occupied = HostelBed::where('hostel_room_id', $room->id)->where('status', 'occupied')->count();
            if ($occupied >= (int) $room->capacity) {
                throw new InvalidArgumentException("Room {$room->room_no} is at full capacity ({$room->capacity}).");
            }
            $existing = HostelAllocation::where('student_id', $student->id)->where('status', 'active')->first();
            if ($existing) {
                throw new InvalidArgumentException('This student already has an active hostel allocation.');
            }
            $allocation = HostelAllocation::create([
                'student_id' => $student->id, 'hostel_bed_id' => $bed->id, 'hostel_room_id' => $room->id,
                'academic_session_id' => $sessionId, 'allocated_date' => today()->toDateString(), 'status' => 'active',
            ]);
            $bed->update(['status' => 'occupied', 'student_id' => $student->id]);

            return $allocation;
        });
    }

    public static function vacate(HostelAllocation $allocation): HostelAllocation
    {
        return DB::transaction(function () use ($allocation) {
            $allocation->update(['status' => 'vacated', 'vacated_date' => today()->toDateString()]);
            $allocation->bed->update(['status' => 'vacant', 'student_id' => null]);

            return $allocation->fresh();
        });
    }
}

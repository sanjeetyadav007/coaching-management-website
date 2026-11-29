<?php

namespace App\Services;

use App\Models\TimetableEntry;
use Illuminate\Support\Facades\DB;

class TimetableService
{
    /** Days 1 (Mon) .. 6 (Sat) matching config working days. */
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    /**
     * Conflict detection: a teacher or a room may not be double-booked in
     * the same session, day and period. Returns a list of human-readable
     * conflict messages (empty = no conflict).
     */
    public static function conflicts(array $data, ?string $ignoreId = null): array
    {
        $conflicts = [];
        $base = TimetableEntry::query()
            ->where('academic_session_id', $data['academic_session_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('period_id', $data['period_id'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        if (! empty($data['section_id'])) {
            $hit = (clone $base)->where('section_id', $data['section_id'])->first();
            if ($hit) $conflicts[] = 'This section already has a lesson in this period.';
        }
        if (! empty($data['teacher_id'])) {
            $hit = (clone $base)->where('teacher_id', $data['teacher_id'])->first();
            if ($hit) $conflicts[] = 'Teacher is already booked in this period (double-booking prevented).';
        }
        if (! empty($data['classroom_id'])) {
            $hit = (clone $base)->where('classroom_id', $data['classroom_id'])->first();
            if ($hit) $conflicts[] = 'Classroom is already booked in this period (double-booking prevented).';
        }

        return $conflicts;
    }

    /** Grid for one section: [day][period_id] => entry. */
    public static function sectionGrid(string $sessionId, string $sectionId)
    {
        return TimetableEntry::with(['period', 'subject', 'teacher', 'classroom'])
            ->where('academic_session_id', $sessionId)->where('section_id', $sectionId)
            ->get()->groupBy(['day_of_week', 'period_id']);
    }

    public static function publish(string $sessionId, string $sectionId): int
    {
        return TimetableEntry::where('academic_session_id', $sessionId)
            ->where('section_id', $sectionId)->where('status', 'draft')->update(['status' => 'published']);
    }
}

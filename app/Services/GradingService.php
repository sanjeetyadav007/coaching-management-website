<?php

namespace App\Services;

use App\Models\GradeScale;
use App\Models\GradeScaleBand;
use App\Models\SystemSetting;

/**
 * Grading: grade + grade point for a percentage, from the school's
 * configured grade scale (DB). Falls back to the config default bands
 * (config/schoolos.php `grading_bands`) when no scale exists — boundaries
 * are never hardcoded in controllers.
 */
class GradingService
{
    /** @return array{grade: string, grade_point: float} */
    public static function gradeFor(float $percentage, ?string $schoolId = null, ?string $scaleId = null): array
    {
        $bands = null;
        if ($scaleId) {
            $bands = GradeScaleBand::where('grade_scale_id', $scaleId)->orderByDesc('min_percentage')->get();
        } elseif ($schoolId) {
            $scale = GradeScale::where('school_id', $schoolId)->where('is_default', true)->first();
            if ($scale) {
                $bands = $scale->bands()->orderByDesc('min_percentage')->get();
            }
        }
        if ($bands === null || $bands->isEmpty()) {
            $bands = collect(config('schoolos.grading_bands', []))->map(fn ($b) => (object) $b)->sortByDesc('min_percentage');
        }
        foreach ($bands as $band) {
            if ($percentage >= (float) $band->min_percentage && $percentage <= (float) $band->max_percentage) {
                return ['grade' => $band->grade, 'grade_point' => (float) $band->grade_point];
            }
        }

        return ['grade' => 'F', 'grade_point' => 0.0];
    }

    public static function defaultScaleFor(string $schoolId): GradeScale
    {
        return GradeScale::where('school_id', $schoolId)->where('is_default', true)->first()
            ?? GradeScale::where('school_id', $schoolId)->first()
            ?? self::seedDefaultScale($schoolId);
    }

    public static function seedDefaultScale(string $schoolId): GradeScale
    {
        $scale = GradeScale::create(['school_id' => $schoolId, 'name' => 'Default (CBSE-style)', 'is_default' => true]);
        foreach (config('schoolos.grading_bands', []) as $band) {
            $scale->bands()->create($band);
        }

        return $scale;
    }

    public static function passPercentage(?string $schoolId = null): float
    {
        if ($schoolId) {
            $v = SystemSetting::where('school_id', $schoolId)->where('key', 'pass_percentage')->value('value');
            if ($v !== null) {
                return (float) $v;
            }
        }

        return (float) config('schoolos.default_settings.pass_percentage', 33);
    }
}

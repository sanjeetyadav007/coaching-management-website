<?php

namespace App\Services;

use App\Models\SystemSetting;

class SettingsService
{
    /**
     * All settings for a school as a key => value array.
     * JSON-typed values are decoded to arrays.
     */
    public static function all(?string $schoolId): array
    {
        $settings = SystemSetting::query()
            ->where('school_id', $schoolId)
            ->get();

        $out = [];
        foreach ($settings as $row) {
            $out[$row->key] = $row->type === 'json'
                ? (json_decode($row->value, true) ?? $row->value)
                : $row->value;
        }

        return $out;
    }

    public static function get(?string $schoolId, string $key, mixed $default = null): mixed
    {
        $row = SystemSetting::query()
            ->where('school_id', $schoolId)
            ->where('key', $key)
            ->first();

        if (! $row) {
            return $default;
        }

        return $row->type === 'json'
            ? (json_decode($row->value, true) ?? $default)
            : $row->value;
    }

    /** Store one setting. Arrays are JSON-encoded automatically. */
    public static function put(?string $schoolId, string $key, mixed $value, string $group = 'general'): void
    {
        $type = is_array($value) ? 'json' : 'string';

        SystemSetting::updateOrCreate(
            ['school_id' => $schoolId, 'key' => $key],
            [
                'value' => $type === 'json' ? json_encode($value) : (string) $value,
                'type' => $type,
                'group' => $group,
            ]
        );
    }
}

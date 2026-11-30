<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateCounter;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Certificates: unique numbers (never reused), verification codes, revocation. */
class CertificateService
{
    public const TYPES = [
        'bonafide' => 'Bonafide Certificate',
        'transfer' => 'Transfer Certificate',
        'leaving' => 'School Leaving Certificate',
        'character' => 'Character Certificate',
        'study' => 'Study Certificate',
        'fee' => 'Fee Certificate',
        'admission' => 'Admission Certificate',
        'custom' => 'Custom Certificate',
    ];

    public static function issue(Student $student, string $type, array $details, User $user): Certificate
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new InvalidArgumentException("Unknown certificate type: {$type}.");
        }

        return DB::transaction(function () use ($student, $type, $details, $user) {
            $prefix = strtoupper(substr($type, 0, 3));
            $counter = CertificateCounter::where('school_id', $student->school_id)->where('type', $type)->lockForUpdate()->first();
            if (! $counter) {
                $counter = CertificateCounter::create(['school_id' => $student->school_id, 'type' => $type, 'prefix' => 'CERT-'.$prefix, 'next_no' => 1]);
            }
            $no = (int) $counter->next_no;
            $counter->increment('next_no');
            $number = $counter->prefix.'-'.now()->format('Y').'-'.str_pad((string) $no, 5, '0', STR_PAD_LEFT);

            return Certificate::create([
                'school_id' => $student->school_id, 'certificate_no' => $number, 'type' => $type,
                'student_id' => $student->id, 'academic_session_id' => $student->academic_session_id,
                'issued_date' => today()->toDateString(), 'issued_by' => $user->id,
                'verification_code' => strtoupper(Str::random(12)), 'status' => 'active', 'details' => $details,
            ]);
        });
    }

    /** Public verification lookup by certificate number or verification code. */
    public static function verify(string $query): ?Certificate
    {
        return Certificate::where('certificate_no', $query)->orWhere('verification_code', strtoupper($query))->first();
    }

    public static function revoke(Certificate $certificate, User $user): Certificate
    {
        $certificate->update(['status' => 'revoked']);
        \App\Models\AuditLog::create(['user_id' => $user->id, 'action' => 'certificate.revoke', 'module' => 'certificates',
            'record_type' => Certificate::class, 'record_id' => $certificate->id,
            'old_values' => ['status' => 'active'], 'new_values' => ['status' => 'revoked']]);

        return $certificate->fresh();
    }
}

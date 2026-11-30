<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\DeliveryLog;
use App\Models\Employee;
use App\Models\NotificationPreference;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Single place that delivers a notification on any channel and records a
 * delivery log for every attempt. In-app + email work locally (log mailer);
 * SMS / WhatsApp / Push are integration-ready only — no provider is
 * connected, so attempts are logged as failed with an honest error instead
 * of pretending delivery.
 */
class NotificationService
{
    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp', 'push'];

    public static function preferencesFor(User $user): NotificationPreference
    {
        return NotificationPreference::firstOrCreate(
            ['user_id' => $user->id],
            ['in_app' => true, 'email' => true, 'sms' => false, 'whatsapp' => false, 'push' => false]
        );
    }

    /**
     * Deliver to one user on the requested channels. Returns the per-channel
     * outcomes. In-app always creates an AppNotification row; email uses the
     * configured mailer; SMS/WhatsApp/push fail honestly when no provider
     * is connected.
     */
    public static function notify(
        User $user,
        string $event,
        string $title,
        string $body,
        array $data = [],
        array $channels = ['in_app'],
        ?string $schoolId = null,
        ?string $relatedType = null,
        ?string $relatedId = null,
        ?string $messageId = null,
    ): array {
        $prefs = self::preferencesFor($user);
        $schoolId ??= $user->school_id;
        $outcomes = [];

        foreach (array_values(array_unique($channels)) as $channel) {
            if (! in_array($channel, self::CHANNELS, true)) {
                continue;
            }
            if (! $prefs->eventEnabled($event) && $channel !== 'in_app') {
                $outcomes[$channel] = 'skipped';
                continue;
            }
            if (! $prefs->channelEnabled($channel)) {
                $outcomes[$channel] = 'skipped';
                self::log($schoolId, $user->id, $channel, $event, $title, $body, 'failed', 'Channel disabled in user preferences.', $relatedType, $relatedId, $messageId);
                continue;
            }

            $outcomes[$channel] = match ($channel) {
                'in_app' => self::deliverInApp($user, $event, $title, $body, $data, $schoolId, $relatedType, $relatedId, $messageId),
                'email' => self::deliverEmail($user, $event, $title, $body, $schoolId, $relatedType, $relatedId, $messageId),
                'sms' => self::deliverProvider($user, $event, $title, $body, 'sms', $schoolId, $relatedType, $relatedId, $messageId),
                'whatsapp' => self::deliverProvider($user, $event, $title, $body, 'whatsapp', $schoolId, $relatedType, $relatedId, $messageId),
                'push' => self::deliverProvider($user, $event, $title, $body, 'push', $schoolId, $relatedType, $relatedId, $messageId),
            };
        }

        return $outcomes;
    }

    private static function deliverInApp(User $user, string $event, string $title, string $body, array $data, ?string $schoolId, ?string $relatedType, ?string $relatedId, ?string $messageId): string
    {
        AppNotification::create([
            'user_id' => $user->id, 'type' => $event, 'title' => $title, 'body' => $body, 'data' => $data,
        ]);
        self::log($schoolId, $user->id, 'in_app', $event, $title, $body, 'delivered', null, $relatedType, $relatedId, $messageId);

        return 'delivered';
    }

    private static function deliverEmail(User $user, string $event, string $title, string $body, ?string $schoolId, ?string $relatedType, ?string $relatedId, ?string $messageId): string
    {
        if (empty($user->email)) {
            self::log($schoolId, $user->id, 'email', $event, $title, $body, 'failed', 'User has no email address.', $relatedType, $relatedId, $messageId);

            return 'failed';
        }

        try {
            Mail::raw($body, function ($m) use ($user, $title) {
                $m->to($user->email)->subject($title);
            });
        } catch (\Throwable $e) {
            Log::warning('Notification email failed', ['user' => $user->id, 'error' => $e->getMessage()]);
            self::log($schoolId, $user->id, 'email', $event, $title, $body, 'failed', $e->getMessage(), $relatedType, $relatedId, $messageId);

            return 'failed';
        }

        self::log($schoolId, $user->id, 'email', $event, $title, $body, 'sent', null, $relatedType, $relatedId, $messageId);

        return 'sent';
    }

    /** SMS / WhatsApp / Push: no provider is connected, so log the failure honestly. */
    private static function deliverProvider(User $user, string $event, string $title, string $body, string $channel, ?string $schoolId, ?string $relatedType, ?string $relatedId, ?string $messageId): string
    {
        $configured = (bool) SettingsService::get($schoolId, "comm.{$channel}.configured", false);
        $label = strtoupper($channel);
        $error = $configured
            ? "{$label} provider is marked configured but no gateway call is implemented for it."
            : "{$label} provider is not connected. Configure it under Communication → Providers.";
        self::log($schoolId, $user->id, $channel, $event, $title, $body, 'failed', $error, $relatedType, $relatedId, $messageId);

        return 'failed';
    }

    public static function log(?string $schoolId, ?string $userId, string $channel, ?string $event, ?string $subject, ?string $body, string $status, ?string $error, ?string $relatedType = null, ?string $relatedId = null, ?string $messageId = null): DeliveryLog
    {
        return DeliveryLog::create([
            'school_id' => $schoolId, 'user_id' => $userId, 'message_id' => $messageId,
            'channel' => $channel, 'event' => $event, 'subject' => $subject, 'body' => $body,
            'status' => $status, 'error' => $error, 'related_type' => $relatedType, 'related_id' => $relatedId,
        ]);
    }

    /** Parent/guardian login users linked to a student. */
    public static function parentUsers(Student $student): array
    {
        $ids = $student->parents()->pluck('user_id')->filter()->unique()->values()->all();

        return $ids ? User::whereIn('id', $ids)->get()->all() : [];
    }

    public static function notifyParents(Student $student, string $event, string $title, string $body, array $channels = ['in_app'], array $data = []): array
    {
        $outcomes = [];
        foreach (self::parentUsers($student) as $user) {
            $outcomes[$user->id] = self::notify($user, $event, $title, $body, $data, $channels, $student->school_id, Student::class, $student->id);
        }

        return $outcomes;
    }

    public static function notifyStudentUser(Student $student, string $event, string $title, string $body, array $channels = ['in_app'], array $data = []): array
    {
        if (! $student->user_id) {
            return [];
        }
        $user = User::find($student->user_id);
        if (! $user) {
            return [];
        }

        return [$user->id => self::notify($user, $event, $title, $body, $data, $channels, $student->school_id, Student::class, $student->id)];
    }

    /** Class teacher of the student's section (or class), resolved to a login user. */
    public static function classTeacherUser(Student $student): ?User
    {
        $section = $student->section_id ? Section::find($student->section_id) : null;
        if ($section?->class_teacher_user_id) {
            return User::find($section->class_teacher_user_id);
        }
        if ($section?->class_teacher_employee_id) {
            $employee = Employee::find($section->class_teacher_employee_id);

            return $employee?->user_id ? User::find($employee->user_id) : null;
        }

        return null;
    }

    public static function notifyClassTeacher(Student $student, string $event, string $title, string $body, array $channels = ['in_app'], array $data = []): array
    {
        $teacher = self::classTeacherUser($student);
        if (! $teacher) {
            return [];
        }

        return [$teacher->id => self::notify($teacher, $event, $title, $body, $data, $channels, $student->school_id, Student::class, $student->id)];
    }

    public static function notifyEmployee(Employee $employee, string $event, string $title, string $body, array $channels = ['in_app'], array $data = []): array
    {
        if (! $employee->user_id) {
            return [];
        }
        $user = User::find($employee->user_id);
        if (! $user) {
            return [];
        }

        return [$user->id => self::notify($user, $event, $title, $body, $data, $channels, $employee->school_id, Employee::class, $employee->id)];
    }
}

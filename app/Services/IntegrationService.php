<?php

namespace App\Services;

use App\Models\DeliveryLog;
use App\Models\IntegrationLog;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;

/**
 * Integrations hub (Phase 7): one registry for every third-party
 * integration, with an HONEST connection status.
 *
 * Status rule, applied the same way to every integration:
 * - `connected` — credentials are present in the server environment
 *   (or the feature is built-in and needs no provider, e.g. QR codes),
 *   and the integration is enabled in settings. No live ping is
 *   performed at page load; a failed live call is recorded in the
 *   integration error log instead, so the hub never claims a live
 *   connection it has not verified.
 * - `not_connected` — no credentials / no provider configured. This is
 *   the default state for everything until real credentials exist.
 * - `error` — credentials are configured but recent calls failed
 *   (failed delivery logs / integration error log rows in the last
 *   24 hours).
 *
 * Credentials are NEVER stored in the database and NEVER in the repo:
 * API keys live in the server environment only. Settings pages only
 * ever store a "configured" flag and a provider/sender name (see
 * CommunicationController::providersUpdate). The only exception is the
 * Razorpay public key id, which is not a secret.
 */
class IntegrationService
{
    public const KEYS = [
        'razorpay', 'upi', 'sms', 'email', 'whatsapp',
        'qr', 'biometric', 'face', 'gps', 'cloud_storage',
    ];

    /** Registry: key => [name, description, settings route name (or null)]. */
    public static function registry(): array
    {
        return [
            'razorpay' => [
                'name' => 'Razorpay',
                'description' => 'Online fee payments (cards, UPI, net-banking). Orders, webhook verification and reconciliation.',
                'route' => 'razorpay.settings',
            ],
            'upi' => [
                'name' => 'UPI payments',
                'description' => 'UPI checkout for fee payments, via Razorpay. UPI can always be recorded as a manual payment method; online UPI checkout needs Razorpay connected.',
                'route' => 'razorpay.settings',
            ],
            'sms' => [
                'name' => 'SMS provider',
                'description' => 'Attendance alerts, fee reminders and OTP-style messages via an SMS gateway.',
                'route' => 'communication.providers',
            ],
            'email' => [
                'name' => 'Email provider',
                'description' => 'Transactional mail (receipts, report cards, notifications) via the configured mailer.',
                'route' => 'communication.providers',
            ],
            'whatsapp' => [
                'name' => 'WhatsApp Business API',
                'description' => 'Parent notifications and fee reminders over WhatsApp Business.',
                'route' => 'communication.providers',
            ],
            'qr' => [
                'name' => 'QR scanning',
                'description' => 'Student ID-card QR codes and QR attendance check-in. Built in — generated locally, no provider needed.',
                'route' => 'attendance.qr',
            ],
            'biometric' => [
                'name' => 'Biometric attendance devices',
                'description' => 'Fingerprint attendance devices. Consent records exist; device sync needs a provider.',
                'route' => 'attendance.biometric',
            ],
            'face' => [
                'name' => 'Face recognition',
                'description' => 'Face-recognition attendance. Consent records exist; recognition needs a provider service.',
                'route' => 'attendance.biometric',
            ],
            'gps' => [
                'name' => 'GPS tracking',
                'description' => 'Live vehicle positions for transport routes. Provider + API key required.',
                'route' => 'transport.gps',
            ],
            'cloud_storage' => [
                'name' => 'Cloud storage',
                'description' => 'Object storage (S3-compatible) for uploads and backups instead of the local disk.',
                'route' => 'settings.index',
            ],
        ];
    }

    /** Status for every integration: key => [state, detail, credential_source]. */
    public static function allStatuses(?string $schoolId): array
    {
        $out = [];
        foreach (self::KEYS as $key) {
            $out[$key] = self::status($key, $schoolId);
        }

        return $out;
    }

    /**
     * @return array{state: string, detail: string, credential_source: string}
     */
    public static function status(string $key, ?string $schoolId): array
    {
        $settings = $schoolId ? SettingsService::all($schoolId) : [];
        $system = static function (string $k) use ($schoolId) {
            return $schoolId
                ? SystemSetting::where('school_id', $schoolId)->where('key', $k)->value('value')
                : SystemSetting::where('key', $k)->value('value');
        };

        $hasRecentErrors = self::hasRecentErrors($key, $schoolId);

        switch ($key) {
            case 'razorpay':
                $s = RazorpayService::status();
                $state = $s['connected'] ? 'connected' : 'not_connected';
                if ($s['connected'] && $hasRecentErrors) {
                    $state = 'error';
                }

                return [
                    'state' => $state,
                    'detail' => $s['connected']
                        ? 'Connected'.($s['key_id'] ? " (key {$s['key_id']})" : '').($hasRecentErrors ? ' — but recent calls failed; see the error log.' : '')
                        : $s['reason'],
                    'credential_source' => 'Environment variables RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET; enabled flag in settings.',
                ];

            case 'upi':
                $razorpay = RazorpayService::status();
                if ($razorpay['connected']) {
                    return [
                        'state' => $hasRecentErrors ? 'error' : 'connected',
                        'detail' => 'Online UPI checkout runs through Razorpay, which is connected. Manual UPI payments can always be recorded.',
                        'credential_source' => 'Via Razorpay (RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET).',
                    ];
                }

                return [
                    'state' => 'not_connected',
                    'detail' => 'Online UPI checkout needs Razorpay connected. UPI can still be recorded as a manual payment method.',
                    'credential_source' => 'Via Razorpay (RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET).',
                ];

            case 'sms':
            case 'whatsapp':
                $configured = (bool) ($settings["comm.{$key}.configured"] ?? false);
                $provider = $settings["comm.{$key}.provider"] ?? null;
                if (! $configured) {
                    return [
                        'state' => 'not_connected',
                        'detail' => 'No provider configured. Set one under Communication → Providers; the API key goes in the server environment, never in the database.',
                        'credential_source' => 'Environment variable (provider-specific key); only the provider name is stored.',
                    ];
                }

                return [
                    'state' => $hasRecentErrors ? 'error' : 'connected',
                    'detail' => 'Provider '.($provider ?: '(unnamed)').' configured'.($hasRecentErrors ? ' — but recent deliveries failed; see the error log.' : '.'),
                    'credential_source' => 'Environment variable (provider-specific key); only the provider name is stored.',
                ];

            case 'email':
                $mailer = config('mail.default');
                if (in_array($mailer, ['log', 'array'], true)) {
                    return [
                        'state' => 'not_connected',
                        'detail' => $mailer === 'log'
                            ? 'Local log mailer: emails are written to storage/logs/laravel.log, not sent. Set MAIL_MAILER=smtp (or another real mailer) with MAIL_HOST / MAIL_USERNAME / MAIL_PASSWORD in the environment.'
                            : 'Array mailer (test/dev only): emails are captured, not sent. Set MAIL_MAILER=smtp (or another real mailer) with MAIL_HOST / MAIL_USERNAME / MAIL_PASSWORD in the environment.',
                        'credential_source' => 'Environment variables MAIL_* (see .env.example).',
                    ];
                }

                return [
                    'state' => $hasRecentErrors ? 'error' : 'connected',
                    'detail' => "Mailer '{$mailer}' configured".($hasRecentErrors ? ' — but recent sends failed; see the error log.' : '. Delivery failures are logged per message.'),
                    'credential_source' => 'Environment variables MAIL_* (see .env.example).',
                ];

            case 'qr':
                return [
                    'state' => 'connected',
                    'detail' => 'Built in: QR codes are generated locally and QR check-in works without any provider.',
                    'credential_source' => 'None needed (local).',
                ];

            case 'biometric':
                $enabled = ($settings['biometric_fingerprint_enabled'] ?? '0') === '1';
                $provider = $settings['biometric_provider'] ?? null;
                if (! $enabled) {
                    return [
                        'state' => 'not_connected',
                        'detail' => 'Fingerprint attendance is disabled. Enable it under Attendance → Biometric and choose a device provider.',
                        'credential_source' => 'Provider credentials in the environment (provider-specific).',
                    ];
                }

                return [
                    'state' => $hasRecentErrors ? 'error' : 'connected',
                    'detail' => 'Fingerprint attendance enabled'.($provider ? " (provider: {$provider})" : '').'. Device pairing is not verified live; sync errors appear in the error log.',
                    'credential_source' => 'Provider credentials in the environment (provider-specific).',
                ];

            case 'face':
                $enabled = ($settings['biometric_face_enabled'] ?? '0') === '1';
                $provider = $settings['biometric_provider'] ?? null;
                if (! $enabled) {
                    return [
                        'state' => 'not_connected',
                        'detail' => 'Face recognition is disabled. Enable it under Attendance → Biometric and choose a recognition provider.',
                        'credential_source' => 'Provider credentials in the environment (provider-specific).',
                    ];
                }

                return [
                    'state' => $hasRecentErrors ? 'error' : 'connected',
                    'detail' => 'Face recognition enabled'.($provider ? " (provider: {$provider})" : '').'. Recognition is not verified live; errors appear in the error log.',
                    'credential_source' => 'Provider credentials in the environment (provider-specific).',
                ];

            case 'gps':
                $provider = $system('gps_provider');
                $keySet = $system('gps_api_key_set') === '1';
                if (! $provider) {
                    return [
                        'state' => 'not_connected',
                        'detail' => 'No GPS provider configured. Set one under Transport → GPS tracking; the API key goes in the server environment.',
                        'credential_source' => 'Environment variable (provider-specific key); only a "key set" flag is stored.',
                    ];
                }
                if (! $keySet) {
                    return [
                        'state' => 'not_connected',
                        'detail' => "Provider '{$provider}' named, but no API key has been provided yet.",
                        'credential_source' => 'Environment variable (provider-specific key); only a "key set" flag is stored.',
                    ];
                }

                return [
                    'state' => $hasRecentErrors ? 'error' : 'connected',
                    'detail' => "Provider '{$provider}' configured with an API key. Live positions are not verified on this page; tracking errors appear in the error log.",
                    'credential_source' => 'Environment variable (provider-specific key); only a "key set" flag is stored.',
                ];

            case 'cloud_storage':
                $disk = config('filesystems.default');
                if ($disk === 's3' && env('AWS_ACCESS_KEY_ID') && env('AWS_SECRET_ACCESS_KEY') && env('AWS_BUCKET')) {
                    return [
                        'state' => $hasRecentErrors ? 'error' : 'connected',
                        'detail' => 'S3-compatible disk configured (bucket '.env('AWS_BUCKET').').',
                        'credential_source' => 'Environment variables AWS_ACCESS_KEY_ID / AWS_SECRET_ACCESS_KEY / AWS_BUCKET.',
                    ];
                }

                return [
                    'state' => 'not_connected',
                    'detail' => "Using the local disk (FILESYSTEM_DISK={$disk}). For cloud storage set FILESYSTEM_DISK=s3 with AWS_ACCESS_KEY_ID / AWS_SECRET_ACCESS_KEY / AWS_BUCKET in the environment.",
                    'credential_source' => 'Environment variables AWS_* (see .env.example).',
                ];
        }

        return ['state' => 'not_connected', 'detail' => 'Unknown integration.', 'credential_source' => '—'];
    }

    /** True when the integration has error-log rows or failed deliveries in the last 24h. */
    public static function hasRecentErrors(string $key, ?string $schoolId): bool
    {
        $since = now()->subDay();
        $logged = IntegrationLog::query()
            ->where('integration', $key)
            ->where('level', 'error')
            ->where('created_at', '>=', $since)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->exists();
        if ($logged) {
            return true;
        }
        if (in_array($key, ['sms', 'whatsapp', 'email', 'push'], true)) {
            return DeliveryLog::query()
                ->where('channel', $key)
                ->where('status', 'failed')
                ->where('created_at', '>=', $since)
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->exists();
        }

        return false;
    }

    /** Recent error rows for one integration (integration log + failed deliveries). */
    public static function recentErrors(string $key, ?string $schoolId, int $limit = 10): Collection
    {
        $logs = IntegrationLog::query()
            ->where('integration', $key)
            ->where('level', 'error')
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->latest()->limit($limit)->get()
            ->map(fn ($row) => [
                'at' => $row->created_at, 'source' => 'integration log', 'message' => $row->message,
            ]);
        if (in_array($key, ['sms', 'whatsapp', 'email', 'push'], true)) {
            $deliveries = DeliveryLog::query()
                ->where('channel', $key)->where('status', 'failed')
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->latest()->limit($limit)->get()
                ->map(fn ($row) => [
                    'at' => $row->created_at, 'source' => 'delivery log',
                    'message' => ($row->error ?? 'Delivery failed').' — '.($row->event ?? $row->title ?? ''),
                ]);
            $logs = $logs->merge($deliveries)->sortByDesc('at')->take($limit)->values();
        }

        return $logs;
    }

    /** Record an integration error (also visible on the hub's error log). */
    public static function logError(string $key, ?string $schoolId, string $message, array $context = []): void
    {
        IntegrationLog::create([
            'school_id' => $schoolId,
            'integration' => $key,
            'level' => 'error',
            'message' => mb_substr($message, 0, 2000),
            'context' => $context === [] ? null : $context,
        ]);
    }
}

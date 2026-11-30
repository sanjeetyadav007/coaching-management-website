<?php

namespace App\Services;

use App\Models\RazorpayOrder;
use App\Models\RazorpayWebhookLog;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Razorpay\Api\Utility;

/**
 * Razorpay integration — INTEGRATION-READY. No credentials are stored in
 * the repo: key id/secret come from environment variables only, and the
 * enabled flag lives in SystemSetting. Until credentials exist the
 * settings page shows "Not connected" and order creation refuses.
 * Card details are never stored anywhere in SCHOOL OS.
 */
class RazorpayService
{
    public static function isConnected(): bool
    {
        return self::status()['connected'];
    }

    public static function status(): array
    {
        $keyId = env('RAZORPAY_KEY_ID');
        $secret = env('RAZORPAY_KEY_SECRET');
        $enabled = SystemSetting::where('key', 'razorpay_enabled')->value('value') === '1';
        $storedKeyId = SystemSetting::where('key', 'razorpay_key_id')->value('value');

        if (! $keyId || ! $secret) {
            return ['connected' => false, 'enabled' => false, 'key_id' => $storedKeyId, 'reason' => 'Razorpay credentials are not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in the environment.'];
        }
        if (! $enabled) {
            return ['connected' => false, 'enabled' => false, 'key_id' => $storedKeyId ?: self::mask($keyId), 'reason' => 'Razorpay is disabled in settings. Enable it to accept online payments.'];
        }

        return ['connected' => true, 'enabled' => true, 'key_id' => $storedKeyId ?: self::mask($keyId), 'reason' => null];
    }

    public static function mask(string $keyId): string
    {
        return strlen($keyId) > 6 ? substr($keyId, 0, 4).'…'.substr($keyId, -4) : '****';
    }

    public static function setEnabled(bool $enabled, ?string $keyId): void
    {
        SystemSetting::updateOrCreate(['key' => 'razorpay_enabled'], ['value' => $enabled ? '1' : '0', 'group' => 'razorpay', 'description' => 'Razorpay online payments enabled']);
        if ($keyId) {
            SystemSetting::updateOrCreate(['key' => 'razorpay_key_id'], ['value' => $keyId, 'group' => 'razorpay', 'description' => 'Razorpay public key id (secret lives only in env)']);
        }
    }

    private static function api(): Api
    {
        $status = self::status();
        if (! $status['connected']) {
            throw new \RuntimeException('Razorpay is not connected: '.($status['reason'] ?? 'unknown reason'));
        }

        return new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));
    }

    /** Create a Razorpay order for a student's outstanding demands. */
    public static function createOrder(Student $student, int $amountPaise, array $demandIds, User $user): RazorpayOrder
    {
        $api = self::api();
        $order = RazorpayOrder::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'amount_paise' => $amountPaise,
            'fee_demand_ids' => $demandIds,
            'receipt_no' => 'RZP-'.uniqid(),
            'status' => 'created',
        ]);

        try {
            $rzpOrder = $api->order->create([
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => $order->receipt_no,
                'notes' => ['student_id' => $student->id, 'school_os_order' => $order->id],
            ]);
            $order->update(['razorpay_order_id' => $rzpOrder['id']]);
        } catch (\Throwable $e) {
            $order->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            Log::error('Razorpay order creation failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            throw $e;
        }

        return $order;
    }

    /** Verify the checkout signature after the customer pays. */
    public static function verifyPaymentSignature(array $attributes): void
    {
        Utility::verifyPaymentSignature($attributes);
    }

    /** Mark an order paid and record the SCHOOL OS payment (idempotent). */
    public static function markOrderPaid(RazorpayOrder $order, string $paymentId, string $signature, User $systemUser): ?\App\Models\FeePayment
    {
        if ($order->status === 'paid' && $order->fee_payment_id) {
            return \App\Models\FeePayment::find($order->fee_payment_id);
        }

        return DB::transaction(function () use ($order, $paymentId, $signature, $systemUser) {
            $order->update(['status' => 'paid', 'razorpay_payment_id' => $paymentId, 'razorpay_signature' => $signature]);
            $demandIds = $order->fee_demand_ids ?? [];
            $allocations = [];
            $remaining = (int) $order->amount_paise;
            foreach ($demandIds as $demandId) {
                if ($remaining <= 0) {
                    break;
                }
                $demand = \App\Models\FeeDemand::find($demandId);
                if (! $demand) {
                    continue;
                }
                $take = min($remaining, $demand->outstandingPaise());
                if ($take > 0) {
                    $allocations[] = ['fee_demand_id' => $demand->id, 'amount_paise' => $take];
                    $remaining -= $take;
                }
            }
            $payment = FeePaymentService::recordPayment([
                'school_id' => $order->school_id,
                'student_id' => $order->student_id,
                'amount_paise' => (int) $order->amount_paise,
                'method' => 'online_gateway',
                'gateway_order_id' => $order->razorpay_order_id,
                'gateway_payment_id' => $paymentId,
                'allocations' => $allocations,
                'remarks' => 'Razorpay online payment',
            ], 'rzp_'.$paymentId, $systemUser);
            $order->update(['fee_payment_id' => $payment->id]);

            return $payment;
        });
    }

    /**
     * Handle a Razorpay webhook. Signature-verified and idempotent by event id.
     * Returns the log row; a bad signature is recorded and rejected.
     */
    public static function handleWebhook(string $rawBody, ?string $signature, ?User $systemUser = null): RazorpayWebhookLog
    {
        $payload = json_decode($rawBody, true) ?: [];
        $eventId = $payload['id'] ?? 'unknown-'.uniqid();
        $eventType = $payload['event'] ?? 'unknown';

        $existing = RazorpayWebhookLog::where('event_id', $eventId)->first();
        if ($existing) {
            return $existing; // idempotent: already processed
        }

        $secret = env('RAZORPAY_WEBHOOK_SECRET');
        $valid = false;
        $error = null;
        if (! $secret) {
            $error = 'RAZORPAY_WEBHOOK_SECRET is not configured; webhook rejected.';
        } else {
            try {
                Utility::verifyWebhookSignature($rawBody, $signature ?? '', $secret);
                $valid = true;
            } catch (\Throwable $e) {
                $error = 'Invalid webhook signature: '.$e->getMessage();
            }
        }

        $log = RazorpayWebhookLog::create([
            'event_id' => $eventId, 'event_type' => $eventType, 'payload' => $rawBody,
            'signature_valid' => $valid, 'processed' => false, 'error' => $error,
        ]);

        if (! $valid) {
            Log::warning('Razorpay webhook rejected', ['event_id' => $eventId, 'error' => $error]);
            // Phase 7: surface rejected webhooks on the Integrations hub.
            IntegrationService::logError('razorpay', null, 'Webhook rejected: '.($error ?? 'invalid signature'), ['event_id' => $eventId, 'event_type' => $eventType]);

            return $log;
        }

        try {
            $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
            $paymentId = $payload['payload']['payment']['entity']['id'] ?? null;
            if ($eventType === 'payment.captured' && $orderId && $paymentId && $systemUser) {
                $order = RazorpayOrder::where('razorpay_order_id', $orderId)->first();
                if ($order) {
                    $sig = $payload['payload']['payment']['entity']['signature'] ?? '';
                    self::markOrderPaid($order, $paymentId, $sig, $systemUser);
                }
            }
            if ($eventType === 'payment.failed' && $orderId) {
                RazorpayOrder::where('razorpay_order_id', $orderId)->update(['status' => 'failed', 'error_message' => $payload['payload']['payment']['entity']['error_description'] ?? 'Payment failed']);
            }
            $log->update(['processed' => true]);
        } catch (\Throwable $e) {
            $log->update(['error' => $e->getMessage()]);
            Log::error('Razorpay webhook processing failed', ['event_id' => $eventId, 'error' => $e->getMessage()]);
        }

        return $log;
    }

    /** Refund a captured Razorpay payment (gateway-side). */
    public static function refundPayment(string $razorpayPaymentId, int $amountPaise): array
    {
        $api = self::api();
        $refund = $api->payment->fetch($razorpayPaymentId)->refund(['amount' => $amountPaise]);

        return $refund->toArray();
    }

    /** Recent webhook/error log for the settings page. */
    public static function recentLogs(int $limit = 20)
    {
        return RazorpayWebhookLog::orderByDesc('created_at')->limit($limit)->get();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\FeeDemand;
use App\Models\RazorpayOrder;
use App\Models\Student;
use App\Services\FeePaymentService;
use App\Services\RazorpayService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayController extends Controller
{
    // ---------- Settings (fees.manage) ----------
    public function settings()
    {
        $status = RazorpayService::status();
        $logs = RazorpayService::recentLogs();
        $orders = RazorpayOrder::where('school_id', auth()->user()->school_id ?? null)
            ->with('student')->latest()->limit(20)->get();

        return view('fees.razorpay-settings', compact('status', 'logs', 'orders'));
    }

    public function settingsUpdate(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'nullable|boolean',
            'key_id' => 'nullable|string|max:50',
        ]);
        RazorpayService::setEnabled((bool) ($data['enabled'] ?? false), $data['key_id'] ?? null);

        return back()->with('success', 'Razorpay settings saved. The secret key is read from the environment only — never stored here.');
    }

    // ---------- Parent / staff checkout ----------
    public function createOrder(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'demand_ids' => 'nullable|array',
            'demand_ids.*' => 'exists:fee_demands,id',
            'amount_rupees' => 'required|numeric|min:1|max:10000000',
        ]);
        $student = Student::findOrFail($data['student_id']);
        $this->ensureSchoolScope($student);
        $user = auth()->user();
        if ($user->hasRoleName('Parent/Guardian') && ! in_array($student->id, $user->linkedStudentIds(), true)) {
            abort(403);
        }
        if (! RazorpayService::isConnected()) {
            return back()->withErrors(['razorpay' => 'Online payment is not connected. Ask the school office to configure Razorpay, or pay by cash / UPI at the counter.']);
        }
        try {
            $order = RazorpayService::createOrder($student, Money::toPaise($data['amount_rupees']), $data['demand_ids'] ?? [], $user);
        } catch (\Throwable $e) {
            Log::error('Razorpay order failed', ['student' => $student->id, 'error' => $e->getMessage()]);

            return back()->withErrors(['razorpay' => 'Could not start the online payment: '.$e->getMessage()]);
        }

        return view('fees.razorpay-checkout', [
            'order' => $order,
            'student' => $student,
            'keyId' => env('RAZORPAY_KEY_ID'),
        ]);
    }

    /** Razorpay checkout posts back here after payment. */
    public function callback(Request $request)
    {
        $data = $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);
        $order = RazorpayOrder::where('razorpay_order_id', $data['razorpay_order_id'])->firstOrFail();
        $this->ensureSchoolScope($order);
        try {
            RazorpayService::verifyPaymentSignature($data);
        } catch (\Throwable $e) {
            $order->update(['status' => 'failed', 'error_message' => 'Signature verification failed: '.$e->getMessage()]);
            Log::warning('Razorpay callback signature failed', ['order' => $order->id]);

            return redirect()->route('fees.parent-portal')->withErrors(['razorpay' => 'Payment verification failed. If money was debited, contact the school office with order '.$order->razorpay_order_id.'.']);
        }
        $payment = RazorpayService::markOrderPaid($order, $data['razorpay_payment_id'], $data['razorpay_signature'], auth()->user());

        return redirect()->route('fees.payments.show', $payment)->with('success', 'Online payment verified. Receipt '.$payment->receipt_no.' issued.');
    }

    // ---------- Webhook (public; signature-verified, idempotent) ----------
    public function webhook(Request $request)
    {
        $log = RazorpayService::handleWebhook(
            $request->getContent(),
            $request->header('X-Razorpay-Signature'),
            null, // no signed-in user in a webhook; markOrderPaid uses the order's school admin below
        );
        // Webhook-paid orders need a recording user: use the school's first admin.
        if ($log->signature_valid && $log->processed) {
            // markOrderPaid already ran inside handleWebhook when a user was given;
            // without one it is deferred — reconcile here with the school admin.
            $payload = json_decode($log->payload, true) ?: [];
            $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
            $paymentId = $payload['payload']['payment']['entity']['id'] ?? null;
            if (($payload['event'] ?? '') === 'payment.captured' && $orderId && $paymentId) {
                $order = RazorpayOrder::where('razorpay_order_id', $orderId)->first();
                if ($order && $order->status !== 'paid') {
                    $admin = \App\Models\User::where('school_id', $order->school_id)->whereHas('roles', fn ($q) => $q->where('slug', 'school-admin'))->first()
                        ?? \App\Models\User::where('school_id', $order->school_id)->first();
                    if ($admin) {
                        RazorpayService::markOrderPaid($order, $paymentId, '', $admin);
                    }
                }
            }
        }

        return response()->json(['ok' => $log->signature_valid], $log->signature_valid ? 200 : 400);
    }

    /** Reconciliation view: Razorpay orders vs recorded payments. */
    public function reconciliation()
    {
        $schoolId = auth()->user()->school_id;
        $orders = RazorpayOrder::where('school_id', $schoolId)->with(['student', 'feePayment'])->latest()->paginate(25);

        return view('fees.razorpay-reconciliation', compact('orders'));
    }
}

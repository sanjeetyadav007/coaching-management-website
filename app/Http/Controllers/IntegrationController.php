<?php

namespace App\Http\Controllers;

use App\Models\IntegrationLog;
use App\Services\IntegrationService;
use Illuminate\Http\Request;

/**
 * Integrations hub (Phase 7): one settings area for every integration —
 * Razorpay, UPI, SMS, email, WhatsApp, QR, biometric, face recognition,
 * GPS and cloud storage. Each card shows its settings link, an honest
 * connection status (see IntegrationService) and its recent error log.
 * Credentials are never stored here; see IntegrationService for the rule.
 */
class IntegrationController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $schoolId = $school?->id;
        $registry = IntegrationService::registry();
        $statuses = IntegrationService::allStatuses($schoolId);
        // NOTE: named $integrationErrors, not $errors — Laravel shares a
        // ViewErrorBag as $errors in every view, and overriding it breaks
        // layouts that call $errors->any().
        $integrationErrors = [];
        foreach (IntegrationService::KEYS as $key) {
            $integrationErrors[$key] = IntegrationService::recentErrors($key, $schoolId, 5);
        }

        return view('integrations.index', [
            'school' => $school,
            'registry' => $registry,
            'statuses' => $statuses,
            'integrationErrors' => $integrationErrors,
        ]);
    }

    public function show(Request $request, string $key)
    {
        abort_if(! in_array($key, IntegrationService::KEYS, true), 404);
        [$school] = DashboardController::context($request);
        $schoolId = $school?->id;
        $registry = IntegrationService::registry();

        return view('integrations.show', [
            'school' => $school,
            'key' => $key,
            'integration' => $registry[$key],
            'status' => IntegrationService::status($key, $schoolId),
            'integrationErrors' => IntegrationService::recentErrors($key, $schoolId, 20),
        ]);
    }

    public function errors(Request $request)
    {
        [$school] = DashboardController::context($request);
        $logs = IntegrationLog::query()
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->latest()->paginate(25)->withQueryString();

        return view('integrations.errors', ['school' => $school, 'logs' => $logs]);
    }
}

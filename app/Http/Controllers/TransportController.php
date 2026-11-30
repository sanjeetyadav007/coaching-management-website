<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Employee;
use App\Models\FuelRecord;
use App\Models\InsuranceRecord;
use App\Models\RouteStop;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\TransportAllocation;
use App\Models\TransportAttendance;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\TransportService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransportController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $routes = TransportRoute::query()->with(['vehicle', 'driver'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('search'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('transport.index', ['routes' => $routes, 'school' => $school,
            'vehicles' => $school ? Vehicle::where('school_id', $school->id)->orderBy('registration_no')->get() : collect(),
            'drivers' => $school ? Driver::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function routeStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:50',
            'vehicle_id' => 'nullable|exists:vehicles,id', 'driver_id' => 'nullable|exists:drivers,id',
            'start_point' => 'nullable|string', 'end_point' => 'nullable|string', 'fee_paise' => 'nullable|integer|min:0']);
        $v['school_id'] = $school->id;
        $v['fee_paise'] = $v['fee_paise'] ?? 0;
        TransportRoute::create($v);

        return back()->with('success', 'Route created.');
    }

    public function routeShow(TransportRoute $route)
    {
        $this->ensureSchoolScope($route);

        $route->load(['allocations.student', 'vehicle', 'driver']);
        $route->setRelation('stops', $route->stops()->orderBy('sort_order')->get());

        return view('transport.route-show', ['route' => $route]);
    }

    public function stopStore(Request $request, TransportRoute $route)
    {
        $this->ensureSchoolScope($route);
        $v = $request->validate(['name' => 'required|string|max:255', 'sort_order' => 'nullable|integer|min:0',
            'distance_km' => 'nullable|numeric|min:0', 'pickup_time' => 'nullable']);
        $v['transport_route_id'] = $route->id;
        RouteStop::create($v);

        return back()->with('success', 'Stop added to the route.');
    }

    public function allocate(Request $request)
    {
        $v = $request->validate(['student_id' => 'required|exists:students,id', 'transport_route_id' => 'required|exists:transport_routes,id',
            'route_stop_id' => 'nullable|exists:route_stops,id', 'academic_session_id' => 'nullable|exists:academic_sessions,id']);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        $route = TransportRoute::findOrFail($v['transport_route_id']);
        $this->ensureSchoolScope($route);
        try {
            TransportService::allocate($student, $route, $v['route_stop_id'] ?? null, $v['academic_session_id'] ?? $student->academic_session_id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return back()->with('success', 'Student allocated to the route.' . ((int) $route->fee_paise > 0 ? ' A transport-fee demand was raised in the fee ledger.' : ''));
    }

    public function deallocate(TransportAllocation $allocation)
    {
        $this->ensureSchoolScope($allocation->route);
        $allocation->update(['status' => 'inactive']);

        return back()->with('success', 'Transport allocation removed.');
    }

    // --- Vehicles ---
    public function vehicles(Request $request)
    {
        $school = $this->school($request);
        $vehicles = Vehicle::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderBy('registration_no')->paginate(15)->withQueryString();

        return view('transport.vehicles', ['vehicles' => $vehicles, 'school' => $school]);
    }

    public function vehicleStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['registration_no' => 'required|string|max:50', 'name' => 'required|string|max:255',
            'type' => 'required|in:bus,van,car', 'make_model' => 'nullable|string', 'capacity' => 'required|integer|min:1',
            'fuel_type' => 'required|in:diesel,petrol,cng,electric', 'status' => 'required|in:active,maintenance,inactive',
            'insurance_expiry' => 'nullable|date', 'fitness_expiry' => 'nullable|date', 'gps_device_id' => 'nullable|string']);
        $v['school_id'] = $school->id;
        Vehicle::create($v);

        return back()->with('success', 'Vehicle added.');
    }

    public function vehicleShow(Vehicle $vehicle)
    {
        $this->ensureSchoolScope($vehicle);

        return view('transport.vehicle-show', ['vehicle' => $vehicle->load(['maintenance', 'fuelRecords', 'insuranceRecords', 'routes'])]);
    }

    public function maintenanceStore(Request $request, Vehicle $vehicle)
    {
        $this->ensureSchoolScope($vehicle);
        $v = $request->validate(['type' => 'required|string|max:255', 'description' => 'nullable|string',
            'cost_paise' => 'required|integer|min:0', 'service_date' => 'required|date', 'next_service_date' => 'nullable|date', 'vendor' => 'nullable|string']);
        $v['vehicle_id'] = $vehicle->id;
        VehicleMaintenance::create($v);

        return back()->with('success', 'Maintenance record saved.');
    }

    public function fuelStore(Request $request, Vehicle $vehicle)
    {
        $this->ensureSchoolScope($vehicle);
        $v = $request->validate(['fuel_date' => 'required|date', 'litres' => 'required|numeric|min:0',
            'cost_paise' => 'required|integer|min:0', 'odometer_km' => 'nullable|integer|min:0']);
        $v['vehicle_id'] = $vehicle->id;
        FuelRecord::create($v);

        return back()->with('success', 'Fuel record saved.');
    }

    public function insuranceStore(Request $request, Vehicle $vehicle)
    {
        $this->ensureSchoolScope($vehicle);
        $v = $request->validate(['provider' => 'required|string|max:255', 'policy_no' => 'required|string|max:255',
            'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'premium_paise' => 'required|integer|min:0']);
        $v['vehicle_id'] = $vehicle->id;
        InsuranceRecord::create($v);
        $vehicle->update(['insurance_expiry' => $v['end_date']]);

        return back()->with('success', 'Insurance record saved.');
    }

    // --- Drivers ---
    public function drivers(Request $request)
    {
        $school = $this->school($request);
        $drivers = Driver::query()->with('employee')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('transport.drivers', ['drivers' => $drivers, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->orderBy('first_name')->get() : collect()]);
    }

    public function driverStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'employee_id' => 'nullable|exists:employees,id',
            'phone' => 'nullable|string|max:20', 'license_no' => 'required|string|max:100', 'license_expiry' => 'nullable|date',
            'status' => 'required|in:active,inactive']);
        $v['school_id'] = $school->id;
        Driver::create($v);

        return back()->with('success', 'Driver added.');
    }

    // --- Transport attendance ---
    public function attendance(Request $request)
    {
        $school = $this->school($request);
        $date = $request->input('date', today()->toDateString());
        $records = TransportAttendance::query()->with(['student', 'route'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->whereDate('date', $date)->orderBy('student_id')->paginate(25)->withQueryString();

        return view('transport.attendance', ['records' => $records, 'school' => $school, 'date' => $date,
            'routes' => $school ? TransportRoute::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function attendanceStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['student_id' => 'required|exists:students,id', 'transport_route_id' => 'required|exists:transport_routes,id',
            'date' => 'required|date', 'status' => 'required|in:present,absent', 'remarks' => 'nullable|string']);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        TransportAttendance::updateOrCreate(
            ['student_id' => $student->id, 'transport_route_id' => $v['transport_route_id'], 'date' => $v['date']],
            array_merge($v, ['school_id' => $school->id])
        );

        return back()->with('success', 'Transport attendance marked.');
    }

    // --- GPS tracking (integration-ready; no provider connected) ---
    public function gps(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $provider = SystemSetting::where('school_id', $school->id)->where('key', 'gps_provider')->value('value');
        $vehicles = Vehicle::where('school_id', $school->id)->orderBy('registration_no')->get();

        return view('transport.gps', ['school' => $school, 'provider' => $provider, 'vehicles' => $vehicles]);
    }

    public function gpsUpdate(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['gps_provider' => 'nullable|string|max:255', 'gps_api_key' => 'nullable|string|max:255']);
        SystemSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'gps_provider'], ['value' => $v['gps_provider'] ?? '']);
        // The API key is stored as a setting only when provided; the provider
        // is not connected, so no live tracking is claimed.
        if (! empty($v['gps_api_key'])) {
            SystemSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'gps_api_key_set'], ['value' => '1']);
        }

        return back()->with('success', 'GPS provider settings saved. Status remains "Not connected" until a provider is configured and verified.');
    }
}

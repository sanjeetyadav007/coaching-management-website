<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelBed;
use App\Models\HostelMaintenanceRequest;
use App\Models\HostelRoom;
use App\Models\HostelVisitor;
use App\Models\Student;
use App\Services\HostelService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class HostelController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $hostels = Hostel::query()->with(['warden', 'rooms.beds'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('hostel.index', ['hostels' => $hostels, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get() : collect()]);
    }

    public function store(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'type' => 'required|in:boys,girls',
            'warden_employee_id' => 'nullable|exists:employees,id', 'address' => 'nullable|string',
            'capacity' => 'required|integer|min:0']);
        $v['school_id'] = $school->id;
        Hostel::create($v);

        return back()->with('success', 'Hostel created.');
    }

    public function show(Hostel $hostel)
    {
        $this->ensureSchoolScope($hostel);

        return view('hostel.show', ['hostel' => $hostel->load(['rooms.beds.student', 'warden']),
            'allocations' => HostelAllocation::whereHas('room', fn ($q) => $q->where('hostel_id', $hostel->id))->with(['student', 'bed'])->where('status', 'active')->paginate(15)]);
    }

    public function roomStore(Request $request, Hostel $hostel)
    {
        $this->ensureSchoolScope($hostel);
        $v = $request->validate(['floor' => 'required|integer|min:0', 'room_no' => 'required|string|max:50', 'capacity' => 'required|integer|min:1']);
        $room = HostelRoom::create(array_merge($v, ['hostel_id' => $hostel->id]));
        for ($i = 1; $i <= (int) $v['capacity']; $i++) {
            $room->beds()->create(['bed_no' => 'B'.$i, 'status' => 'vacant']);
        }

        return back()->with('success', "Room {$v['room_no']} created with {$v['capacity']} beds.");
    }

    public function allocateForm(Request $request, Hostel $hostel)
    {
        $this->ensureSchoolScope($hostel);

        return view('hostel.allocate', ['hostel' => $hostel,
            'beds' => HostelBed::whereHas('room', fn ($q) => $q->where('hostel_id', $hostel->id))->where('status', 'vacant')->with('room')->get(),
            'students' => Student::where('school_id', $hostel->school_id)->where('status', 'active')->orderBy('first_name')->limit(300)->get()]);
    }

    public function allocate(Request $request, Hostel $hostel)
    {
        $this->ensureSchoolScope($hostel);
        $v = $request->validate(['student_id' => 'required|exists:students,id', 'hostel_bed_id' => 'required|exists:hostel_beds,id',
            'academic_session_id' => 'nullable|exists:academic_sessions,id']);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        $bed = HostelBed::findOrFail($v['hostel_bed_id']);
        try {
            HostelService::allocate($student, $bed, $v['academic_session_id'] ?? $student->academic_session_id, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return redirect()->route('hostel.show', $hostel)->with('success', 'Student allocated to the bed.');
    }

    public function vacate(Request $request, HostelAllocation $allocation)
    {
        $this->ensureSchoolScope($allocation->bed->room->hostel);
        HostelService::vacate($allocation);

        return back()->with('success', 'Bed vacated.');
    }

    public function attendance(Request $request)
    {
        $school = $this->school($request);
        $date = $request->input('date', today()->toDateString());
        $records = HostelAttendance::query()->with(['student', 'hostel'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->whereDate('date', $date)->paginate(25)->withQueryString();

        return view('hostel.attendance', ['records' => $records, 'school' => $school, 'date' => $date,
            'hostels' => $school ? Hostel::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function attendanceStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['student_id' => 'required|exists:students,id', 'hostel_id' => 'required|exists:hostels,id',
            'date' => 'required|date', 'status' => 'required|in:present,absent,leave', 'remarks' => 'nullable|string']);
        $student = Student::findOrFail($v['student_id']);
        $this->ensureSchoolScope($student);
        HostelAttendance::updateOrCreate(
            ['student_id' => $student->id, 'hostel_id' => $v['hostel_id'], 'date' => $v['date']],
            array_merge($v, ['school_id' => $school->id])
        );

        return back()->with('success', 'Hostel attendance marked.');
    }

    public function visitors(Request $request)
    {
        $school = $this->school($request);
        $visitors = HostelVisitor::query()->with(['hostel', 'student'])->whereHas('hostel', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->latest()->paginate(15)->withQueryString();

        return view('hostel.visitors', ['visitors' => $visitors, 'school' => $school,
            'hostels' => $school ? Hostel::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect()]);
    }

    public function visitorStore(Request $request)
    {
        $v = $request->validate(['hostel_id' => 'required|exists:hostels,id', 'student_id' => 'required|exists:students,id',
            'visitor_name' => 'required|string|max:255', 'relation' => 'nullable|string', 'phone' => 'nullable|string|max:20',
            'visit_date' => 'required|date', 'check_in' => 'nullable', 'check_out' => 'nullable', 'purpose' => 'nullable|string']);
        $hostel = Hostel::findOrFail($v['hostel_id']);
        $this->ensureSchoolScope($hostel);
        HostelVisitor::create($v);

        return back()->with('success', 'Visitor recorded.');
    }

    public function maintenance(Request $request)
    {
        $school = $this->school($request);
        $requests = HostelMaintenanceRequest::query()->with(['hostel', 'room'])->whereHas('hostel', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('hostel.maintenance', ['requests' => $requests, 'school' => $school,
            'hostels' => $school ? Hostel::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'rooms' => $school ? HostelRoom::whereHas('hostel', fn ($q) => $q->where('school_id', $school->id))->orderBy('room_no')->get() : collect()]);
    }

    public function maintenanceStore(Request $request)
    {
        $v = $request->validate(['hostel_id' => 'required|exists:hostels,id', 'hostel_room_id' => 'nullable|exists:hostel_rooms,id',
            'title' => 'required|string|max:255', 'description' => 'nullable|string', 'priority' => 'required|in:low,normal,high']);
        $hostel = Hostel::findOrFail($v['hostel_id']);
        $this->ensureSchoolScope($hostel);
        $v['requested_by_employee_id'] = $request->user()->employeeProfiles()->first()?->id;
        HostelMaintenanceRequest::create($v);

        return back()->with('success', 'Maintenance request raised.');
    }

    public function maintenanceStatus(Request $request, HostelMaintenanceRequest $maintenance)
    {
        $this->ensureSchoolScope($maintenance->hostel);
        $v = $request->validate(['status' => 'required|in:open,in_progress,resolved']);
        $maintenance->update($v);

        return back()->with('success', 'Maintenance request updated.');
    }
}

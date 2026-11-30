<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Holiday;
use App\Models\SchoolEvent;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    public const EVENT_TYPES = ['event', 'meeting', 'ptm', 'staff_meeting', 'activity'];

    /** Real calendar view: SchoolEvents + exam schedules + holidays. */
    public function index(Request $request)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $month = $request->input('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $days = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $days[$day->format('Y-m-d')] = ['date' => $day->copy(), 'items' => []];
        }

        // whereDate, not whereBetween on date strings: Eloquent's `date`
        // cast stores 'Y-m-d H:i:s' in SQLite, so a whereBetween upper bound
        // of '2026-11-30' would wrongly exclude rows dated that day.
        $events = SchoolEvent::where('school_id', $school->id)
            ->whereDate('event_date', '>=', $start->toDateString())
            ->whereDate('event_date', '<=', $end->toDateString())
            ->orderBy('event_date')->get();
        foreach ($events as $event) {
            $key = $event->event_date->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['items'][] = ['kind' => $event->event_type, 'title' => $event->title,
                    'time' => $event->start_time ? substr((string) $event->start_time, 0, 5) : null,
                    'location' => $event->location, 'id' => $event->id, 'model' => 'event'];
            }
        }

        $exams = Exam::where('school_id', $school->id)
            ->where(function ($q) use ($start, $end) {
                $q->whereDate('start_date', '>=', $start->toDateString())
                    ->whereDate('start_date', '<=', $end->toDateString())
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->whereDate('end_date', '>=', $start->toDateString())
                            ->whereDate('end_date', '<=', $end->toDateString());
                    });
            })->get();
        foreach ($exams as $exam) {
            foreach (CarbonPeriod::create(max($exam->start_date, $start), min($exam->end_date, $end)) as $day) {
                $key = $day->format('Y-m-d');
                if (isset($days[$key])) {
                    $days[$key]['items'][] = ['kind' => 'exam', 'title' => $exam->name,
                        'time' => null, 'location' => null, 'id' => $exam->id, 'model' => 'exam'];
                }
            }
        }

        $holidays = Holiday::where('school_id', $school->id)
            ->where(function ($q) use ($start, $end) {
                $q->whereDate('date_from', '>=', $start->toDateString())
                    ->whereDate('date_from', '<=', $end->toDateString())
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->whereDate('date_to', '>=', $start->toDateString())
                            ->whereDate('date_to', '<=', $end->toDateString());
                    });
            })->get();
        foreach ($holidays as $holiday) {
            foreach (CarbonPeriod::create(max($holiday->date_from, $start), min($holiday->date_to, $end)) as $day) {
                $key = $day->format('Y-m-d');
                if (isset($days[$key])) {
                    $days[$key]['items'][] = ['kind' => 'holiday', 'title' => $holiday->title,
                        'time' => null, 'location' => null, 'id' => $holiday->id, 'model' => 'holiday'];
                }
            }
        }

        // Weeks starting Monday, for the grid.
        $weeks = [];
        $week = [];
        $cursor = $start->copy()->startOfWeek(Carbon::MONDAY);
        $last = $end->copy()->endOfWeek(Carbon::SUNDAY);
        while ($cursor->lte($last)) {
            $key = $cursor->format('Y-m-d');
            $week[] = $days[$key] ?? ['date' => $cursor->copy(), 'items' => [], 'outside' => true];
            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
            $cursor->addDay();
        }

        return view('calendar.index', [
            'school' => $school, 'session' => $session, 'month' => $month,
            'start' => $start, 'weeks' => $weeks,
            'prevMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'upcoming' => $events->filter(fn ($e) => $e->event_date->greaterThanOrEqualTo(today()))->take(10),
        ]);
    }

    public function create()
    {
        return view('calendar.form', ['event' => new SchoolEvent()]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'event_date' => ['required', 'date'],
            'event_type' => ['required', Rule::in(self::EVENT_TYPES)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'audience' => ['nullable', Rule::in(['all', 'students', 'parents', 'teachers', 'staff'])],
            'status' => ['nullable', Rule::in(['active', 'cancelled'])],
        ]);
        $v['school_id'] = $school->id;
        $v['status'] = $v['status'] ?? 'active';
        $event = SchoolEvent::create($v);

        return redirect()->route('calendar.index', ['month' => $event->event_date->format('Y-m')])
            ->with('success', 'Calendar event added.');
    }

    public function destroy(SchoolEvent $event)
    {
        $this->ensureSchoolScope($event);
        $event->delete();

        return back()->with('success', 'Calendar event removed.');
    }
}

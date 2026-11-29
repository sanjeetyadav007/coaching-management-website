@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard']]" />
@endsection

@section('content')
@php
    $m = $metrics ?? [];
    $att = $m['attendanceToday'] ?? ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0];
    $activities = $recentActivities ?? collect();
    $events = $upcomingEvents ?? collect();
    $attTrend = $attendanceTrend ?? ['labels' => [], 'present' => [], 'absent' => []];
    $feeTrend = $feeTrend ?? ['labels' => [], 'amounts' => []];
    $hasAttTrend = !empty($attTrend['labels']) && (array_sum($attTrend['present'] ?? []) + array_sum($attTrend['absent'] ?? []) > 0);
    $hasFeeTrend = !empty($feeTrend['labels']) && array_sum($feeTrend['amounts'] ?? []) > 0;
    $schoolName = $school->name ?? ($schoolName ?? 'Demo Public School');
@endphp

<div class="sos-page-header">
    <div>
        <h1 class="sos-page-title">Welcome back{{ auth()->user() ? ', ' . e(explode(' ', auth()->user()->name)[0]) : '' }}</h1>
        <p class="sos-page-subtitle">{{ $schoolName }} &middot; Session {{ $session->name ?? '—' }} &middot; {{ now()->format('l, d F Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        <x-sos-button variant="secondary" icon="calendar-plus" href="{{ route('placeholder.show', ['module' => 'events']) }}">Add event</x-sos-button>
        <x-sos-button variant="primary" icon="user-plus" href="{{ route('placeholder.show', ['module' => 'admissions']) }}">New admission</x-sos-button>
    </div>
</div>

{{-- Metric cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Students" :value="number_format($m['students'] ?? 0)" icon="users" sub="Active enrolments" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Teachers" :value="number_format($m['teachers'] ?? 0)" icon="graduation-cap" sub="Teaching staff" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Employees" :value="number_format($m['employees'] ?? 0)" icon="briefcase" sub="All staff" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Classes" :value="number_format($m['classes'] ?? 0)" icon="book-open" sub="Across all levels" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Admissions today" :value="number_format($m['admissionsToday'] ?? 0)" icon="user-plus" sub="Joined today" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Fee collected" :value="'₹' . number_format($m['feeCollected'] ?? 0)" icon="wallet" sub="This session" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Fee outstanding" :value="'₹' . number_format($m['feeOutstanding'] ?? 0)" icon="alert-circle" sub="Unpaid demands" /></div>
    <div class="col-6 col-lg-3"><x-sos-stat-card label="Attendance today" :value="($att['total'] ?? 0) > 0 ? number_format($att['present'] ?? 0) . ' / ' . number_format($att['total']) : '0'" icon="calendar-check" sub="Present / marked" /></div>
</div>

{{-- Today's attendance breakdown --}}
<div class="row g-3 mb-4">
    <div class="col-12">
        <x-sos-card title="Today's attendance" subtitle="Student attendance recorded for {{ now()->format('d F Y') }}">
            @if(($att['total'] ?? 0) > 0)
                <div class="row g-3">
                    <div class="col-6 col-md-3"><div class="sos-stat-label">Present</div><div class="sos-stat-value text-success">{{ number_format($att['present'] ?? 0) }}</div></div>
                    <div class="col-6 col-md-3"><div class="sos-stat-label">Absent</div><div class="sos-stat-value text-danger">{{ number_format($att['absent'] ?? 0) }}</div></div>
                    <div class="col-6 col-md-3"><div class="sos-stat-label">Late</div><div class="sos-stat-value text-warning">{{ number_format($att['late'] ?? 0) }}</div></div>
                    <div class="col-6 col-md-3"><div class="sos-stat-label">Total marked</div><div class="sos-stat-value">{{ number_format($att['total'] ?? 0) }}</div></div>
                </div>
            @else
                <x-sos-empty-state icon="calendar-check" title="No attendance recorded today yet"
                    description="Attendance for today has not been marked. Once teachers mark attendance, the counts will appear here." />
            @endif
        </x-sos-card>
    </div>
</div>

{{-- Charts --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <x-sos-card title="Attendance trend" subtitle="Last 7 days — present vs absent">
            @if($hasAttTrend)
                <div style="height: 260px;"><canvas id="attendanceChart" aria-label="Attendance trend chart"></canvas></div>
            @else
                <x-sos-empty-state icon="bar-chart-3" title="No attendance data for the last 7 days"
                    description="Attendance trends will appear here once attendance is recorded." />
            @endif
        </x-sos-card>
    </div>
    <div class="col-12 col-lg-5">
        <x-sos-card title="Fee collection" subtitle="By month, this session">
            @if($hasFeeTrend)
                <div style="height: 260px;"><canvas id="feeChart" aria-label="Fee collection chart"></canvas></div>
            @else
                <x-sos-empty-state icon="wallet" title="No fee collections recorded yet"
                    description="Monthly fee collection will appear here once payments are recorded." />
            @endif
        </x-sos-card>
    </div>
</div>

{{-- Quick actions --}}
<div class="row g-3 mb-4">
    <div class="col-12">
        <x-sos-card title="Quick actions">
            <div class="d-flex flex-wrap gap-2">
                <x-sos-button variant="secondary" icon="user-plus" href="{{ route('placeholder.show', ['module' => 'admissions']) }}">New admission</x-sos-button>
                <x-sos-button variant="secondary" icon="calendar-check" href="{{ route('placeholder.show', ['module' => 'attendance']) }}">Mark attendance</x-sos-button>
                <x-sos-button variant="secondary" icon="receipt" href="{{ route('placeholder.show', ['module' => 'fees']) }}">Collect fee</x-sos-button>
                <x-sos-button variant="secondary" icon="file-text" href="{{ route('placeholder.show', ['module' => 'examinations']) }}">Enter marks</x-sos-button>
                <x-sos-button variant="secondary" icon="megaphone" href="{{ route('placeholder.show', ['module' => 'announcements']) }}">New announcement</x-sos-button>
                <x-sos-button variant="secondary" icon="settings" href="{{ route('settings.index') }}">School settings</x-sos-button>
            </div>
        </x-sos-card>
    </div>
</div>

<div class="row g-3">
    {{-- Recent activity --}}
    <div class="col-12 col-lg-7">
        <x-sos-card title="Recent activity" subtitle="Latest actions across the school">
            @if($activities->count())
                <x-sos-table :headers="['User', 'Action', 'Module', 'When']">
                    @foreach($activities as $activity)
                        <tr>
                            <td>{{ $activity->user->name ?? ($activity->user_name ?? 'System') }}</td>
                            <td>{{ $activity->action }}</td>
                            <td><x-sos-badge variant="neutral">{{ $activity->module }}</x-sos-badge></td>
                            <td class="text-muted">{{ optional($activity->created_at)->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-sos-table>
            @else
                <x-sos-empty-state icon="activity" title="No activity recorded yet"
                    description="Actions taken in the system — logins, settings changes, admissions — will appear here." />
            @endif
        </x-sos-card>
    </div>

    {{-- Upcoming events --}}
    <div class="col-12 col-lg-5">
        <x-sos-card title="Upcoming events" subtitle="Next scheduled events and holidays">
            @if($events->count())
                <ul class="list-unstyled mb-0">
                    @foreach($events as $event)
                        <li class="d-flex gap-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="sos-stat-icon" style="width:2.4rem;height:2.4rem">
                                <i data-lucide="{{ ($event->event_type ?? '') === 'holiday' ? 'palmtree' : (($event->event_type ?? '') === 'exam' ? 'file-text' : 'calendar') }}"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="fw-semibold">{{ $event->title }}</div>
                                <div class="text-muted small">
                                    {{ optional($event->event_date)->format('d M Y') ?? $event->event_date }}
                                    @if(!empty($event->event_type)) &middot; {{ ucfirst($event->event_type) }} @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-sos-empty-state icon="calendar" title="No upcoming events"
                    description="Scheduled events, exams and holidays will appear here." />
            @endif
        </x-sos-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    var attCtx = document.getElementById('attendanceChart');
    if (attCtx) {
        new Chart(attCtx, {
            type: 'bar',
            data: {
                labels: @json($attTrend['labels'] ?? []),
                datasets: [
                    { label: 'Present', data: @json($attTrend['present'] ?? []), backgroundColor: '#15803d', borderRadius: 4 },
                    { label: 'Absent', data: @json($attTrend['absent'] ?? []), backgroundColor: '#b91c1c', borderRadius: 4 },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });
    }
    var feeCtx = document.getElementById('feeChart');
    if (feeCtx) {
        new Chart(feeCtx, {
            type: 'line',
            data: {
                labels: @json($feeTrend['labels'] ?? []),
                datasets: [{ label: 'Collected (₹)', data: @json($feeTrend['amounts'] ?? []), borderColor: '#1e3a5f', backgroundColor: 'rgba(30,58,95,.08)', fill: true, tension: .35 }],
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
        });
    }
});
</script>
@endpush

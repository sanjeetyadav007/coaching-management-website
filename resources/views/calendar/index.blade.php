@extends('layouts.app')
@section('title', 'Calendar')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Calendar']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Academic Calendar — {{ $start->format('F Y') }}</h1><p class="sos-page-subtitle">School events, examinations and holidays from the live records — not a static mock.</p></div>
<div class="d-flex gap-2"><x-sos-button href="{{ route('calendar.index', ['month' => $prevMonth]) }}" variant="secondary">‹ Previous</x-sos-button><x-sos-button href="{{ route('calendar.index', ['month' => $nextMonth]) }}" variant="secondary">Next ›</x-sos-button>
@can('calendar.create')<x-sos-button href="{{ route('calendar.create') }}" icon="plus">New Event</x-sos-button>@endcan</div></div>
<x-sos-card>
<div class="table-responsive"><table class="sos-table"><thead><tr><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th></tr></thead>
<tbody>
@foreach($weeks as $week)<tr>
@foreach($week as $day)<td style="vertical-align: top; min-width: 110px; {{ isset($day['outside']) ? 'opacity: .45;' : '' }}">
<div class="fw-semibold">{{ $day['date']->format('j') }}</div>
@foreach($day['items'] as $item)<div class="small mb-1"><x-sos-badge variant="{{ $item['kind'] === 'holiday' ? 'danger' : ($item['kind'] === 'exam' ? 'primary' : 'neutral') }}">{{ ucfirst($item['kind']) }}</x-sos-badge> {{ $item['title'] }}@if($item['time']) · {{ $item['time'] }}@endif</div>@endforeach
</td>@endforeach
</tr>@endforeach
</tbody></table></div>
</x-sos-card>
<x-sos-card title="Upcoming events">
@if($upcoming->isEmpty())<x-sos-empty-state icon="calendar" title="No upcoming events" description="Add an event, meeting or parent-teacher meeting to see it here." />@else
<ul class="list-unstyled mb-0">@foreach($upcoming as $event)<li class="py-2 border-bottom d-flex justify-content-between gap-2"><span><strong>{{ $event->title }}</strong> <span class="text-muted">· {{ ucfirst($event->event_type) }}@if($event->location) · {{ $event->location }}@endif</span></span><span class="text-muted">{{ $event->event_date->format('d M Y') }}@if($event->start_time) {{ substr((string) $event->start_time, 0, 5) }}@endif</span>
@can('calendar.delete')<form method="POST" action="{{ route('calendar.destroy', $event) }}" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm" type="submit">Delete</button></form>@endcan
</li>@endforeach</ul>
@endif
</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Timetable')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Timetable']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Timetable</h1><p class="sos-page-subtitle">Class timetables with conflict-checked teacher, subject and room allocation.</p></div><span class="d-flex gap-2"><a href="{{ route('timetable.periods') }}" class="sos-btn sos-btn-secondary">Periods</a><a href="{{ route('timetable.classrooms') }}" class="sos-btn sos-btn-secondary">Classrooms</a><a href="{{ route('timetable.my') }}" class="sos-btn sos-btn-secondary">My timetable</a><a href="{{ route('timetable.substitutes') }}" class="sos-btn sos-btn-secondary">Substitutes</a>@can('timetable.create')<x-sos-button href="{{ route('timetable.entries.create') }}" variant="primary" icon="plus">Add entry</x-sos-button>@endcan</span></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Class timetable">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-4"><select name="section_id" class="sos-input" onchange="this.form.submit()"><option value="">Select section</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ $section?->id === $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
@if($section)<div class="col-md-8 text-end d-flex gap-2 justify-content-end align-items-center">
@can('timetable.manage')<form method="POST" action="{{ route('timetable.publish') }}">@csrf<input type="hidden" name="section_id" value="{{ $section->id }}"><button class="sos-btn sos-btn-primary">Publish drafts</button></form>@endcan
<a href="{{ route('timetable.printable', ['section_id' => $section->id]) }}" target="_blank" class="sos-btn sos-btn-secondary">Printable</a></div>@endif</form>
@if(! $section)<x-sos-empty-state icon="calendar-days" title="No section selected" description="Pick a section to see its timetable." />@elseif($periods->isEmpty())<x-sos-empty-state icon="clock" title="No periods configured" description="Add periods first — e.g. Period 1 08:00–08:45, Break, Period 2." />@else
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Day</th>@foreach($periods as $p)<th>{{ $p->name }}<br><small class="text-muted">{{ substr($p->start_time, 0, 5) }}–{{ substr($p->end_time, 0, 5) }}</small></th>@endforeach</tr></thead>
<tbody>
@foreach([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $dow => $day)
<tr><td><strong>{{ $day }}</strong></td>
@foreach($periods as $p)
@php $e = $grid->get($dow)?->get($p->id)?->first(); @endphp
<td>@if($e)<strong>{{ $e->subject?->name ?? '—' }}</strong><br><small>{{ $e->teacher?->first_name }} {{ $e->teacher?->last_name }}</small><br><small class="text-muted">{{ $e->classroom?->name ?? '' }} · {{ ucfirst($e->status) }}</small>
@can('timetable.edit')<br><a href="{{ route('timetable.entries.edit', $e) }}" class="small">Edit</a>@endcan
@elseif($p->type !== 'lecture')<span class="text-muted">{{ ucfirst($p->type) }}</span>@else<span class="text-muted">—</span>@endif</td>
@endforeach</tr>@endforeach
</tbody></table></div>@endif</x-sos-card>
@endsection

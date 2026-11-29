@extends('layouts.app')
@section('title', 'Student Attendance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Student Attendance']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Student Attendance</h1><p class="sos-page-subtitle">Mark daily attendance for your assigned sections.</p></div><span class="d-flex gap-2"><a href="{{ route('attendance.analytics') }}" class="sos-btn sos-btn-secondary">Analytics</a><a href="{{ route('attendance.qr') }}" class="sos-btn sos-btn-secondary">QR check-in</a><a href="{{ route('attendance.corrections') }}" class="sos-btn sos-btn-secondary">Corrections</a><a href="{{ route('attendance.locks') }}" class="sos-btn sos-btn-secondary">Locks</a><a href="{{ route('attendance.biometric') }}" class="sos-btn sos-btn-secondary">Biometric</a></span></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Mark attendance">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-4"><select name="section_id" class="sos-input" onchange="this.form.submit()"><option value="">Select section</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ $section?->id === $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-3"><input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="sos-input" onchange="this.form.submit()"></div>
<div class="col-md-2"><a href="{{ route('attendance.export', ['section_id' => $section?->id]) }}" class="sos-btn sos-btn-secondary">Export CSV</a></div></form>
@if(! $section)<x-sos-empty-state icon="calendar-check" title="No section selected" description="Pick one of your assigned sections to mark attendance." />@elseif($locked)<div class="alert alert-warning">Attendance for this date is locked. Use Corrections to request a change.</div>
@elseif($students->isEmpty())<x-sos-empty-state icon="users" title="No active students in this section" description="Students appear here once enrolled in this section." />@else
<form method="POST" action="{{ route('attendance.store') }}">@csrf
<input type="hidden" name="section_id" value="{{ $section->id }}"><input type="hidden" name="date" value="{{ $date }}">
<x-sos-table :headers="['Student', 'Admission no.', 'Status', 'Arrival', 'Departure', 'Remarks']">
@foreach($students as $s)@php $r = $records->get($s->id); @endphp
<tr><td>{{ $s->fullName() }}</td><td>{{ $s->admission_no }}</td>
<td><select name="attendance[{{ $s->id }}][status]" class="sos-input">
@foreach(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half-day', 'leave' => 'Leave', 'holiday' => 'Holiday'] as $v => $label)<option value="{{ $v }}" {{ ($r?->status ?? 'present') === $v ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></td>
<td><input type="time" name="attendance[{{ $s->id }}][arrival_time]" value="{{ $r?->arrival_time ? substr($r->arrival_time, 0, 5) : '' }}" class="sos-input"></td>
<td><input type="time" name="attendance[{{ $s->id }}][departure_time]" value="{{ $r?->departure_time ? substr($r->departure_time, 0, 5) : '' }}" class="sos-input"></td>
<td><input name="attendance[{{ $s->id }}][remarks]" value="{{ $r?->remarks }}" class="sos-input" maxlength="500"></td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save attendance</x-sos-button></div></form>@endif</x-sos-card>
@endsection

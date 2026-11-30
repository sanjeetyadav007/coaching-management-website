@extends('layouts.app')
@section('title', 'Staff Attendance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Staff Attendance</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Mark attendance — {{ $date }}">
@can('hr.create')<form method="POST" action="{{ route('hr.staff-attendance.store') }}" class="row g-2">@csrf
<div class="col-md-4"><select name="employee_id" class="sos-input" required><option value="">Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }} ({{ $e->employee_id }})</option>@endforeach</select></div>
<div class="col-md-2"><input name="date" type="date" class="sos-input" value="{{ $date }}" required></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="half_day">Half day</option><option value="leave">Leave</option></select></div>
<div class="col-md-2"><input name="check_in" type="time" class="sos-input" placeholder="Check-in"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Mark</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Records">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="date" type="date" class="sos-input" value="{{ $date }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">View date</x-sos-button></div></form>
@if($records->isEmpty())<x-sos-empty-state icon="calendar-check" title="No records for this date" description="Mark staff attendance above." />@else
<x-sos-table :headers="['Employee', 'Date', 'Status', 'Check-in', 'Check-out']">
@foreach($records as $r)<tr><td>{{ $r->employee?->fullName() ?? '—' }}</td><td>{{ $r->date->format('d M Y') }}</td><td>{{ ucfirst(str_replace('_', ' ', $r->status)) }}</td><td>{{ $r->check_in ?? '—' }}</td><td>{{ $r->check_out ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$records" /></div>@endif</x-sos-card>
@endsection

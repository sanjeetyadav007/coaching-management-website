@extends('layouts.app')
@section('title', 'Attendance Corrections')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Attendance Corrections']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Attendance Corrections</h1><p class="sos-page-subtitle">Request and approve corrections to locked or wrongly marked attendance.</p></div><a href="{{ route('attendance.index') }}" class="sos-btn sos-btn-secondary">Mark attendance</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Correction requests">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input" onchange="this.form.submit()"><option value="">All statuses</option><option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option><option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option><option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option></select></div></form>
@if($items->isEmpty())<x-sos-empty-state icon="edit-3" title="No correction requests" description="Corrections are requested from a student's attendance record." />@else
<x-sos-table :headers="['Student', 'Date', 'From', 'To', 'Reason', 'Status', 'Requested by', '']">
@foreach($items as $c)<tr><td>{{ $c->record?->attendable?->fullName() }}</td><td>{{ $c->record?->date?->format('d M Y') }}</td><td>{{ ucfirst($c->current_status) }}</td><td>{{ ucfirst(str_replace('_', ' ', $c->requested_status)) }}</td><td>{{ $c->reason }}</td><td>{{ ucfirst($c->status) }}</td><td>{{ $c->requestedBy?->name ?? '—' }}</td>
<td class="text-end">@if($c->status === 'pending')@can('attendance.approve')
<form method="POST" action="{{ route('attendance.corrections.review', $c) }}" class="d-inline">@csrf<input type="hidden" name="status" value="approved"><button class="sos-btn sos-btn-primary sos-btn-sm">Approve</button></form>
<form method="POST" action="{{ route('attendance.corrections.review', $c) }}" class="d-inline">@csrf<input type="hidden" name="status" value="rejected"><button class="sos-btn sos-btn-danger sos-btn-sm">Reject</button></form>
@endcan
@endif</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$items" /></div>@endif</x-sos-card>
@can('attendance.create')
<x-sos-card title="Request a correction" class="mt-3">
<p class="text-muted small">Find the record on the student's attendance page, or paste its ID here. Corrections apply only after approval.</p>
<form method="POST" action="{{ route('attendance.corrections.store') }}">@csrf
<div class="row g-3"><div class="col-md-4"><label class="form-label">Attendance record ID *</label><input name="attendance_record_id" class="sos-input" required placeholder="UUID of the attendance record"></div>
<div class="col-md-3"><label class="form-label">Correct status *</label><select name="requested_status" class="sos-input"><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="half_day">Half-day</option><option value="leave">Leave</option><option value="holiday">Holiday</option></select></div>
<div class="col-md-5"><label class="form-label">Reason *</label><input name="reason" class="sos-input" required maxlength="1000"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Submit correction request</x-sos-button></div></form></x-sos-card>
@endcan
@endsection

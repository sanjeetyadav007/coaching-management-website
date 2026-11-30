@extends('layouts.app')
@section('title', 'Leave Management')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Leave Management</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New leave request">
@can('hr.create')<form method="POST" action="{{ route('hr.leaves.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="employee_id" class="sos-input" required><option value="">Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="leave_type_id" class="sos-input" required><option value="">Leave type</option>@foreach($leaveTypes as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->days_per_year }}/yr)</option>@endforeach</select></div>
<div class="col-md-2"><input name="start_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="end_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="reason" class="sos-input" placeholder="Reason" required></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Submit</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Add leave type">
@can('hr.create')<form method="POST" action="{{ route('hr.leave-types.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Name" required></div>
<div class="col-md-2"><input name="code" class="sos-input" placeholder="Code" required></div>
<div class="col-md-2"><input name="days_per_year" type="number" step="0.5" class="sos-input" placeholder="Days/year" required></div>
<div class="col-md-3"><label class="form-check-label"><input type="checkbox" name="is_paid" value="1" checked> Paid</label> <label class="form-check-label ms-3"><input type="checkbox" name="carry_forward" value="1"> Carry forward</label></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Add type</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Leave requests">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($leaves->isEmpty())<x-sos-empty-state icon="calendar-check" title="No leave requests" description="Leave requests appear here for approval; approval deducts the balance." />@else
<x-sos-table :headers="['Employee', 'Type', 'Dates', 'Days', 'Status', '']">
@foreach($leaves as $l)<tr><td>{{ $l->employee?->fullName() ?? '—' }}</td><td>{{ $l->leaveType?->name ?? '—' }}</td><td>{{ $l->start_date?->format('d M Y') }} – {{ $l->end_date?->format('d M Y') }}</td><td>{{ $l->days }}</td><td>{{ ucfirst($l->status) }}</td>
<td class="text-end">@can('hr.approve')@if($l->status === 'pending')<form method="POST" action="{{ route('hr.leaves.review', $l) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="1"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>
<form method="POST" action="{{ route('hr.leaves.review', $l) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="0"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Reject</button></form>@endif @endcan
<a href="{{ route('hr.leave-balances', $l->employee) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Balances</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$leaves" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'HR & Payroll')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">HR & Payroll</h1><p class="sos-page-subtitle">Departments, recruitment, contracts, staff attendance, leave, appraisals and exits.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Active employees" :value="$employees" /></div>
<div class="col-md-3"><x-sos-stat-card label="Pending leave requests" :value="$pendingLeaves" /></div>
<div class="col-md-3"><x-sos-stat-card label="Open job postings" :value="$openJobs" /></div>
<div class="col-md-3"><x-sos-stat-card label="Pending exits" :value="$pendingExits" /></div></div>
<x-sos-card title="Recent leave requests">
@if($recentLeaves->isEmpty())<p class="text-muted">No leave requests yet.</p>@else
<x-sos-table :headers="['Employee', 'Leave type', 'Dates', 'Days', 'Status']">
@foreach($recentLeaves as $l)<tr><td>{{ $l->employee?->fullName() ?? '—' }}</td><td>{{ $l->leaveType?->name ?? '—' }}</td><td>{{ $l->start_date?->format('d M Y') }} – {{ $l->end_date?->format('d M Y') }}</td><td>{{ $l->days }}</td><td>{{ ucfirst($l->status) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Recent job applications">
@if($recentApplications->isEmpty())<p class="text-muted">No applications yet.</p>@else
<x-sos-table :headers="['Applicant', 'Job', 'Status', 'Applied']">
@foreach($recentApplications as $a)<tr><td>{{ $a->applicant_name }}</td><td>{{ $a->posting?->title ?? '—' }}</td><td>{{ ucfirst($a->status) }}</td><td>{{ $a->created_at->format('d M Y') }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Concessions & Scholarships')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Concessions']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Concessions &amp; Scholarships</h1><p class="sos-page-subtitle">Percentage / fixed discounts, sibling and staff-child concessions, scholarships and financial assistance — all approved by someone other than the requester.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-8"><x-sos-card title="Concessions">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($concessions->isEmpty())<x-sos-empty-state icon="percent" title="No concessions yet" description="Request a discount for a student; it needs approval before it applies." />@else
<x-sos-table :headers="['Student', 'Type', 'Value', 'Fee head', 'Status', 'Requested by', '']">
@foreach($concessions as $c)<tr>
<td>{{ $c->student?->fullName() ?? '—' }}</td><td>{{ ucfirst($c->type) }}</td>
<td>{{ $c->type === 'percentage' ? $c->percent.'%' : \App\Support\Money::format((int)$c->amount_paise) }}</td>
<td>{{ $c->feeHead?->name ?? 'All heads' }}</td><td>{{ ucfirst($c->status) }}</td><td>{{ $c->requester?->name ?? '—' }}</td>
<td class="text-end">@if($c->status === 'pending') @can('fees.approve')
<form method="POST" action="{{ route('fees.concessions.approve', $c) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>
<form method="POST" action="{{ route('fees.concessions.reject', $c) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Reject</button></form>@endcan @endif</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$concessions" /></div>@endif</x-sos-card></div>
<div class="col-lg-4">@can('fees.create')<x-sos-card title="Request concession">
<form method="POST" action="{{ route('fees.concessions.store') }}">@csrf
<div class="mb-2"><label class="form-label">Student</label><select name="student_id" class="sos-input" required><option value="">Select…</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_no }})</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Academic session</label><select name="academic_session_id" class="sos-input" required>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $s->is_current ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Fee head (optional = all heads)</label><select name="fee_head_id" class="sos-input"><option value="">All fee heads</option>@foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Type</label><select name="type" class="sos-input" required>@foreach(\App\Models\FeeConcession::TYPES as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Percent (for percentage type)</label><input name="percent" type="number" step="0.01" min="0" max="100" class="sos-input"></div>
<div class="mb-2"><label class="form-label">Fixed amount (₹)</label><input name="amount_rupees" type="number" step="0.01" min="0" class="sos-input"></div>
<div class="mb-2"><label class="form-label">Reason</label><input name="reason" class="sos-input" maxlength="500"></div>
<div class="row g-2"><div class="col-6"><label class="form-label">Valid from</label><input name="valid_from" type="date" class="sos-input"></div><div class="col-6"><label class="form-label">Valid to</label><input name="valid_to" type="date" class="sos-input"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Request concession</x-sos-button></div></form></x-sos-card>@endcan</div>
</div>
@endsection

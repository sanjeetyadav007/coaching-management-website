@extends('layouts.app')
@section('title', 'Fee Demands')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Fee Demands']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Fee Demands</h1><p class="sos-page-subtitle">Monthly demands, pending tracking and outstanding balances.</p></div>@can('fees.create')<x-sos-button href="{{ route('fees.generate.form') }}" variant="primary" icon="calendar-plus">Generate demands</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Demands">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><select name="academic_session_id" class="sos-input"><option value="">All sessions</option>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ request('academic_session_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['unpaid','partial','paid','waived','cancelled'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="fee_head" class="sos-input"><option value="">All fee heads</option>@foreach($heads as $h)<option value="{{ $h->name }}" {{ request('fee_head') === $h->name ? 'selected' : '' }}>{{ $h->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="billing_period" class="sos-input" placeholder="Period YYYY-MM" value="{{ request('billing_period') }}"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($demands->isEmpty())<x-sos-empty-state icon="file-text" title="No demands yet" description="Generate monthly demands from the fee structures." />@else
<x-sos-table :headers="['Student', 'Fee head', 'Period', 'Amount', 'Concession', 'Late fee', 'Paid', 'Outstanding', 'Due', 'Status', '']">
@foreach($demands as $d)<tr>
<td><a href="{{ route('fees.ledger', $d->student) }}">{{ $d->student?->fullName() ?? '—' }}</a></td>
<td>{{ $d->fee_head }}</td><td>{{ $d->billing_period }}</td>
<td>{{ \App\Support\Money::format((int)$d->amount_paise) }}</td>
<td>{{ \App\Support\Money::format((int)$d->concession_paise) }}</td>
<td>{{ \App\Support\Money::format((int)$d->late_fee_paise) }}</td>
<td>{{ \App\Support\Money::format($d->allocatedPaise()) }}</td>
<td>{{ \App\Support\Money::format($d->outstandingPaise()) }}</td>
<td>{{ $d->due_date?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($d->status) }}</td>
<td class="text-end"><a href="{{ route('fees.demands.show', $d) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$demands" /></div>@endif</x-sos-card>
@endsection

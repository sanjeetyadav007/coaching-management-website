@extends('layouts.app')
@section('title', 'Refunds')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Refunds']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Refunds</h1><p class="sos-page-subtitle">Refund requests with approval workflow and a full audit trail — the ledger and accounting are reversed on processing.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Refunds">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','approved','processed','rejected'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($refunds->isEmpty())<x-sos-empty-state icon="rotate-ccw" title="No refunds yet" description="Refunds are requested from a payment and approved by someone other than the requester." />@else
<x-sos-table :headers="['Student', 'Receipt', 'Amount', 'Reason', 'Status', 'Requested by', '']">
@foreach($refunds as $r)<tr>
<td>{{ $r->student?->fullName() ?? '—' }}</td><td><a href="{{ route('fees.payments.show', $r->payment) }}">{{ $r->payment?->receipt_no }}</a></td>
<td>{{ \App\Support\Money::format((int)$r->amount_paise) }}</td><td>{{ $r->reason }}</td><td>{{ ucfirst($r->status) }}</td><td>{{ $r->requester?->name ?? '—' }}</td>
<td class="text-end">@if($r->status === 'pending') @can('fees.approve')<form method="POST" action="{{ route('fees.refunds.process', $r) }}" class="d-inline" onsubmit="return confirm('Process this refund? The ledger and accounting entries are reversed.')">@csrf<button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve &amp; process</button></form>@endcan @endif</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$refunds" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Fee Demand')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fee Demands', 'url' => route('fees.demands.index')], ['label' => $demand->fee_head]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $demand->fee_head }} — {{ $demand->billing_period }}</h1><p class="sos-page-subtitle">{{ $demand->student?->fullName() }} · {{ $demand->student?->admission_no }} · Status: {{ ucfirst($demand->status) }}</p></div>
@can('fees.create')<x-sos-button href="{{ route('fees.payments.create', ['student_id' => $demand->student_id]) }}" variant="primary" icon="plus">Record payment</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-6"><x-sos-card title="Demand">
<x-sos-table :headers="['Field', 'Value']">
<tr><td>Student</td><td><a href="{{ route('fees.ledger', $demand->student) }}">{{ $demand->student?->fullName() }}</a></td></tr>
<tr><td>Fee head</td><td>{{ $demand->fee_head }}</td></tr>
<tr><td>Billing period</td><td>{{ $demand->billing_period }}</td></tr>
<tr><td>Amount</td><td>{{ \App\Support\Money::format((int)$demand->amount_paise) }}</td></tr>
<tr><td>Concession</td><td>{{ \App\Support\Money::format((int)$demand->concession_paise) }}</td></tr>
<tr><td>Late fee</td><td>{{ \App\Support\Money::format((int)$demand->late_fee_paise) }}</td></tr>
<tr><td>Net payable</td><td>{{ \App\Support\Money::format($demand->netAmountPaise()) }}</td></tr>
<tr><td>Paid</td><td>{{ \App\Support\Money::format($demand->allocatedPaise()) }}</td></tr>
<tr><td>Outstanding</td><td><strong>{{ \App\Support\Money::format($demand->outstandingPaise()) }}</strong></td></tr>
<tr><td>Due date</td><td>{{ $demand->due_date?->format('d M Y') ?? '—' }}</td></tr>
</x-sos-table></x-sos-card></div>
<div class="col-lg-6"><x-sos-card title="Payments against this demand">
@if($demand->allocations->isEmpty())<x-sos-empty-state icon="receipt" title="No payments yet" description="Payments allocated to this demand will appear here." />@else
<x-sos-table :headers="['Receipt', 'Amount', 'Paid on']">@foreach($demand->allocations as $a)<tr><td><a href="{{ route('fees.payments.show', $a->payment) }}">{{ $a->payment?->receipt_no }}</a></td><td>{{ \App\Support\Money::format((int)$a->amount_paise) }}</td><td>{{ $a->payment?->paid_at?->format('d M Y') }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card>
@can('fees.edit')<x-sos-card title="Actions" class="mt-3">
<div class="d-flex gap-2">
<form method="POST" action="{{ route('fees.demands.waive', $demand) }}" onsubmit="return confirm('Waive this demand? The outstanding balance is written off.')">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Waive demand</button></form>
<form method="POST" action="{{ route('fees.demands.cancel', $demand) }}" onsubmit="return confirm('Cancel this demand? Only possible with no payments.')">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Cancel demand</button></form>
</div></x-sos-card>@endcan</div>
</div>
@endsection

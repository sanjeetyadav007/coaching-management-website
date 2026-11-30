@extends('layouts.app')
@section('title', 'Payment ' . $payment->receipt_no)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Payments', 'url' => route('fees.payments.index')], ['label' => $payment->receipt_no]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Receipt {{ $payment->receipt_no }}</h1><p class="sos-page-subtitle">{{ $payment->student?->fullName() }} · {{ \App\Support\Money::format((int)$payment->amount_paise) }} · {{ ucfirst(str_replace('_', ' ', $payment->method)) }} · {{ ucfirst($payment->status) }}</p></div>
<div class="d-flex gap-2"><a href="{{ route('fees.payments.receipt-pdf', $payment) }}" class="sos-btn sos-btn-primary">Receipt PDF</a><a href="{{ route('fees.payments.receipt-print', $payment) }}" class="sos-btn sos-btn-secondary" target="_blank">Print view</a></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-6"><x-sos-card title="Payment">
<x-sos-table :headers="['Field', 'Value']">
<tr><td>Receipt no.</td><td>{{ $payment->receipt_no }} @if($payment->status === 'cancelled') <span class="badge bg-danger">VOIDED</span> @endif</td></tr>
<tr><td>Student</td><td><a href="{{ route('fees.ledger', $payment->student) }}">{{ $payment->student?->fullName() }}</a></td></tr>
<tr><td>Amount</td><td>{{ \App\Support\Money::format((int)$payment->amount_paise) }}</td></tr>
<tr><td>Method</td><td>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td></tr>
<tr><td>Reference</td><td>{{ $payment->reference_no ?? '—' }}</td></tr>
@if($payment->cheque_no)<tr><td>Cheque</td><td>{{ $payment->cheque_no }} ({{ $payment->cheque_date?->format('d M Y') }})</td></tr>@endif
@if($payment->gateway_payment_id)<tr><td>Gateway payment</td><td>{{ $payment->gateway_payment_id }}</td></tr>@endif
<tr><td>Paid on</td><td>{{ $payment->paid_at?->format('d M Y H:i') }}</td></tr>
<tr><td>Status</td><td>{{ ucfirst($payment->status) }}</td></tr>
<tr><td>Advance</td><td>{{ $payment->is_advance ? 'Yes — unallocated advance' : 'No' }}</td></tr>
</x-sos-table></x-sos-card></div>
<div class="col-lg-6"><x-sos-card title="Allocated to demands">
@if($payment->allocations->isEmpty())<x-sos-empty-state icon="inbox" title="No allocations" description="This payment is held as an advance." />@else
<x-sos-table :headers="['Fee head', 'Period', 'Amount']">@foreach($payment->allocations as $a)<tr><td>{{ $a->feeDemand?->fee_head }}</td><td>{{ $a->feeDemand?->billing_period }}</td><td>{{ \App\Support\Money::format((int)$a->amount_paise) }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card>
@if($payment->refunds->isNotEmpty())<x-sos-card title="Refunds" class="mt-3">
<x-sos-table :headers="['Amount', 'Status', 'Requested']">@foreach($payment->refunds as $r)<tr><td>{{ \App\Support\Money::format((int)$r->amount_paise) }}</td><td>{{ ucfirst($r->status) }}</td><td>{{ $r->created_at->format('d M Y') }}</td></tr>@endforeach</x-sos-table></x-sos-card>@endif
@can('fees.edit')<x-sos-card title="Actions" class="mt-3">
<div class="d-flex flex-wrap gap-2">
@if($payment->status === 'pending')<form method="POST" action="{{ route('fees.payments.verify', $payment) }}">@csrf<button class="sos-btn sos-btn-primary" type="submit">Verify payment</button></form>@endif
@if($payment->status === 'verified')<form method="POST" action="{{ route('fees.payments.cancel', $payment) }}" onsubmit="return confirm('Cancel this payment? The receipt stays voided and the number is never reused.')">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Cancel payment</button></form>@endif
@can('fees.edit')@if($payment->is_advance || $payment->allocations->sum('amount_paise') < $payment->amount_paise)<form method="POST" action="{{ route('fees.payments.apply-advance', $payment) }}">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Apply advance to demands</button></form>@endif @endcan
</div>
@if($payment->status === 'verified')
<form method="POST" action="{{ route('fees.refunds.store', $payment) }}" class="row g-2 mt-3">@csrf
<div class="col-md-4"><input name="amount_rupees" type="number" step="0.01" min="0.01" class="sos-input" placeholder="Refund amount (₹)" required></div>
<div class="col-md-5"><input name="reason" class="sos-input" placeholder="Refund reason" required maxlength="500"></div>
<div class="col-md-3"><x-sos-button type="submit" variant="secondary">Request refund</x-sos-button></div></form>
<p class="text-muted mt-1">Refunds need approval by someone other than the requester.</p>
@endif</x-sos-card>@endcan</div>
</div>
@endsection

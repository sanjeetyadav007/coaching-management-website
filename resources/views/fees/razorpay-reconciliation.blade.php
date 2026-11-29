@extends('layouts.app')
@section('title', 'Razorpay Reconciliation')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Razorpay Reconciliation']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Razorpay Reconciliation</h1><p class="sos-page-subtitle">Every Razorpay order matched against its recorded SCHOOL OS payment.</p></div></div>
<x-sos-card title="Orders">
@if($orders->isEmpty())<x-sos-empty-state icon="credit-card" title="No Razorpay orders yet" description="Online orders will appear here with their payment status." />@else
<x-sos-table :headers="['Order', 'Student', 'Amount', 'Status', 'Payment receipt', 'Created']">
@foreach($orders as $o)<tr><td>{{ $o->razorpay_order_id ?? $o->receipt_no }}</td><td>{{ $o->student?->fullName() ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$o->amount_paise) }}</td><td>{{ ucfirst($o->status) }}</td>
<td>@if($o->feePayment)<a href="{{ route('fees.payments.show', $o->feePayment) }}">{{ $o->feePayment->receipt_no }}</a>@else — @endif</td>
<td>{{ $o->created_at->format('d M Y H:i') }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$orders" /></div>@endif</x-sos-card>
@endsection

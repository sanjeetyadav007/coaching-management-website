@extends('layouts.app')
@section('title', 'Parent Fee Portal')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Parent Fee Portal']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Parent Fee Portal</h1><p class="sos-page-subtitle">Fee structure, demands, outstanding fees, payment history and concessions for your children only.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(! $razorpay['connected'])<div class="alert alert-warning"><strong>Online payment: Not connected.</strong> {{ $razorpay['reason'] }} You can still view all dues and receipts here; pay by cash / UPI at the school counter.</div>@endif
@if($notifications->isNotEmpty())
<x-sos-card title="Fee reminders" class="mb-3">
@foreach($notifications as $n)<div class="mb-1"><strong>{{ $n->created_at->format('d M Y') }}:</strong> {{ $n->body }}</div>@endforeach
</x-sos-card>@endif
@if(empty($children))<x-sos-empty-state icon="users" title="No linked children" description="No students are linked to your parent account yet. Contact the school office." />@endif
@foreach($children as $child)
@php $student = $child['student']; $ledger = $child['ledger']; @endphp
<x-sos-card :title="$student->fullName().' — '.$student->schoolClass?->name.' '.$student->section?->name" class="mb-3">
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Outstanding" :value="\App\Support\Money::format((int)$ledger['outstanding_paise'])" icon="wallet" /></div>
<div class="col-md-3"><x-sos-stat-card label="Demanded" :value="\App\Support\Money::format((int)$ledger['demanded_paise'])" icon="file-text" /></div>
<div class="col-md-3"><x-sos-stat-card label="Paid" :value="\App\Support\Money::format((int)$ledger['paid_paise'])" icon="check-circle" /></div>
<div class="col-md-3"><x-sos-stat-card label="Concessions" :value="\App\Support\Money::format((int)$ledger['concession_paise'])" icon="percent" /></div>
</div>
<h5>Monthly demands</h5>
@if($child['demands']->isEmpty())<p class="text-muted">No demands yet.</p>@else
<x-sos-table :headers="['Fee head', 'Period', 'Due', 'Net payable', 'Outstanding', 'Status']">
@foreach($child['demands'] as $d)<tr><td>{{ $d->fee_head }}</td><td>{{ $d->billing_period }}</td><td>{{ $d->due_date?->format('d M Y') }}</td><td>{{ \App\Support\Money::format($d->netAmountPaise()) }}</td><td>{{ \App\Support\Money::format($d->outstandingPaise()) }}</td><td>{{ ucfirst($d->status) }}</td></tr>@endforeach
</x-sos-table>@endif
<h5 class="mt-3">Payment history</h5>
@if($child['payments']->isEmpty())<p class="text-muted">No payments recorded yet.</p>@else
<x-sos-table :headers="['Receipt', 'Amount', 'Method', 'Paid on', 'Status', '']">
@foreach($child['payments'] as $p)<tr><td>{{ $p->receipt_no }}</td><td>{{ \App\Support\Money::format((int)$p->amount_paise) }}</td><td>{{ ucfirst(str_replace('_', ' ', $p->method)) }}</td><td>{{ $p->paid_at?->format('d M Y') }}</td><td>{{ ucfirst($p->status) }}</td><td><a href="{{ route('fees.payments.receipt-pdf', $p) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Receipt PDF</a></td></tr>@endforeach
</x-sos-table>@endif
@if($child['concessions']->isNotEmpty())
<h5 class="mt-3">Concessions</h5>
<x-sos-table :headers="['Type', 'Value', 'Fee head']">
@foreach($child['concessions'] as $c)<tr><td>{{ ucfirst($c->type) }}</td><td>{{ $c->type === 'percentage' ? $c->percent.'%' : \App\Support\Money::format((int)$c->amount_paise) }}</td><td>{{ $c->feeHead?->name ?? 'All heads' }}</td></tr>@endforeach
</x-sos-table>@endif
<div class="mt-3 d-flex gap-2">
<a href="{{ route('fees.ledger', $student) }}" class="sos-btn sos-btn-secondary">Full ledger</a>
@if($ledger['outstanding_paise'] > 0)
@if($razorpay['connected'])
<form method="POST" action="{{ route('razorpay.orders.store') }}">@csrf
<input type="hidden" name="student_id" value="{{ $student->id }}">
<input type="hidden" name="amount_rupees" value="{{ \App\Support\Money::fromPaise((int)$ledger['outstanding_paise']) }}">
@foreach($child['demands']->whereIn('status', ['unpaid', 'partial']) as $d)<input type="hidden" name="demand_ids[]" value="{{ $d->id }}">@endforeach
<button class="sos-btn sos-btn-primary" type="submit">Pay {{ \App\Support\Money::format((int)$ledger['outstanding_paise']) }} online</button></form>
@else
<span class="sos-btn sos-btn-secondary" aria-disabled="true">Pay online — not connected</span>
@endif
@endif
</div>
</x-sos-card>
@endforeach
<x-sos-card title="Fee structure (current heads)">
<x-sos-table :headers="['Fee head', 'Category']">@foreach($heads as $h)<tr><td>{{ $h->name }}</td><td>{{ ucfirst($h->category) }}</td></tr>@endforeach</x-sos-table>
</x-sos-card>
@endsection

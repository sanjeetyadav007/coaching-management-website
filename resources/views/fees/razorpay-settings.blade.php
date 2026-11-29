@extends('layouts.app')
@section('title', 'Razorpay Settings')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Razorpay Settings']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Razorpay Settings</h1><p class="sos-page-subtitle">Online fee payments. Card details are never stored in SCHOOL OS.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-6">
<x-sos-card title="Connection status">
@if($status['connected'])
<div class="alert alert-success"><strong>Connected.</strong> Key ID: {{ $status['key_id'] }}. Online payments are live.</div>
@else
<div class="alert alert-warning"><strong>Not connected.</strong> {{ $status['reason'] }}</div>
@endif
<p class="text-muted">Credentials come from the environment (<code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code>, <code>RAZORPAY_WEBHOOK_SECRET</code>) — never from this form and never committed to the repo. The webhook URL is <code>{{ route('razorpay.webhook') }}</code>.</p>
<form method="POST" action="{{ route('razorpay.settings.update') }}">@csrf @method('PUT')
<div class="mb-2"><label class="form-label">Key ID (public, for display)</label><input name="key_id" class="sos-input" maxlength="50" value="{{ $status['key_id'] }}" placeholder="rzp_test_…"></div>
<div class="mb-3 form-check"><input type="checkbox" name="enabled" value="1" class="form-check-input" id="rzp-enabled" {{ $status['enabled'] ? 'checked' : '' }}><label class="form-check-label" for="rzp-enabled">Enable online payments</label></div>
<x-sos-button type="submit" variant="primary">Save settings</x-sos-button></form>
</x-sos-card>
<x-sos-card title="Recent orders" class="mt-3">
@if($orders->isEmpty())<x-sos-empty-state icon="credit-card" title="No Razorpay orders yet" description="Orders created from the parent portal will appear here." />@else
<x-sos-table :headers="['Order', 'Student', 'Amount', 'Status']">
@foreach($orders as $o)<tr><td>{{ $o->razorpay_order_id ?? $o->receipt_no }}</td><td>{{ $o->student?->fullName() ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$o->amount_paise) }}</td><td>{{ ucfirst($o->status) }}</td></tr>@endforeach
</x-sos-table>@endif
</x-sos-card>
</div>
<div class="col-lg-6">
<x-sos-card title="Webhook & error log">
@if($logs->isEmpty())<x-sos-empty-state icon="activity" title="No webhook events yet" description="Signature failures and processing errors are recorded here." />@else
<x-sos-table :headers="['Event', 'Type', 'Signature', 'Processed', 'When']">
@foreach($logs as $l)<tr><td>{{ $l->event_id }}</td><td>{{ $l->event_type }}</td><td>{{ $l->signature_valid ? 'Valid' : 'INVALID' }}</td><td>{{ $l->processed ? 'Yes' : 'No' }}</td><td>{{ $l->created_at->format('d M Y H:i') }}</td></tr>@endforeach
</x-sos-table>@endif
</x-sos-card>
</div>
</div>
@endsection

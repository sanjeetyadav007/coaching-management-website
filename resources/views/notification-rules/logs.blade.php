@extends('layouts.app')
@section('title', 'Delivery Log')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Notification Rules', 'url' => route('notification-rules.index')], ['label' => 'Delivery Log']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Delivery Log</h1><p class="sos-page-subtitle">Every attempted delivery, on every channel — including failures and why they failed.</p></div></div>
<x-sos-card>
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><select name="channel" class="sos-input" onchange="this.form.submit()"><option value="">All channels</option>@foreach(['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push'] as $k => $label)<option value="{{ $k }}" {{ request('channel') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="sos-input" onchange="this.form.submit()"><option value="">All statuses</option>@foreach(['queued' => 'Queued', 'sent' => 'Sent', 'delivered' => 'Delivered', 'failed' => 'Failed'] as $k => $label)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="event" class="sos-input" onchange="this.form.submit()"><option value="">All events</option>@foreach(['student.absent' => 'Student absent', 'fee.due' => 'Fee due', 'fee.overdue' => 'Fee overdue', 'payment.successful' => 'Payment successful', 'result.published' => 'Result published', 'homework.assigned' => 'Homework assigned', 'leave.approved' => 'Leave approved', 'admission.approved' => 'Admission approved'] as $k => $label)<option value="{{ $k }}" {{ request('event') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
</form>
@if($logs->isEmpty())<x-sos-empty-state icon="list-checks" title="No deliveries yet" description="Deliveries are logged here as soon as a rule, message or automation sends one." />@else
<x-sos-table :headers="['When', 'User', 'Channel', 'Event', 'Subject', 'Status', 'Error']">
@foreach($logs as $log)<tr><td>{{ $log->created_at?->format('d M Y H:i') }}</td><td>{{ $log->user?->name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $log->channel)) }}</td><td>{{ $log->event ?? '—' }}</td><td>{{ $log->subject ?? '—' }}</td><td><x-sos-badge variant="{{ $log->status === 'failed' ? 'danger' : ($log->status === 'delivered' ? 'success' : 'neutral') }}">{{ ucfirst($log->status) }}</x-sos-badge></td><td class="small text-muted">{{ $log->error ?? '—' }}</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$logs" /></div>
@endif
</x-sos-card>
@endsection

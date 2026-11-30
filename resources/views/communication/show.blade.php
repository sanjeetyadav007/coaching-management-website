@extends('layouts.app')
@section('title', 'Message')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Message']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $message->subject }}</h1><p class="sos-page-subtitle">{{ ucfirst($message->type) }} · {{ ucfirst(str_replace('_', ' ', $message->audience_type)) }} · {{ implode(', ', $message->channels ?? []) }}</p></div>
<div class="d-flex gap-2"><x-sos-badge variant="{{ $message->status === 'sent' ? 'success' : ($message->status === 'failed' ? 'danger' : 'neutral') }}">{{ ucfirst($message->status) }}</x-sos-badge>
@can('communication.manage')
@if(in_array($message->status, ['draft', 'scheduled', 'failed'], true))<form method="POST" action="{{ route('communication.send-now', $message) }}">@csrf<x-sos-button type="submit" variant="secondary" icon="send">Send now</x-sos-button></form>@endif
@endcan</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Message body"><p class="mb-1">{{ $message->body }}</p><p class="text-muted small mb-0">Sent by {{ $message->sender?->name ?? '—' }} · {{ $message->created_at?->format('d M Y H:i') }}@if($message->scheduled_at) · Scheduled for {{ $message->scheduled_at->format('d M Y H:i') }}@endif</p></x-sos-card>
<x-sos-card title="Delivery status per recipient" subtitle="Every attempted delivery is recorded here.">
@if($recipients->isEmpty())<x-sos-empty-state icon="users" title="No recipients yet" description="Recipients appear once the message is queued for delivery." />@else
<x-sos-table :headers="['Recipient', 'Channel', 'Status', 'Error', 'Sent']">
@foreach($recipients as $r)<tr><td>{{ $r->user?->name ?? '—' }}</td><td>{{ ucfirst($r->channel) }}</td><td><x-sos-badge variant="{{ $r->status === 'delivered' ? 'success' : ($r->status === 'failed' ? 'danger' : 'neutral') }}">{{ ucfirst($r->status) }}</x-sos-badge></td><td class="small text-muted">{{ $r->error ?? '—' }}</td><td>{{ $r->sent_at?->format('d M Y H:i') ?? '—' }}</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$recipients" /></div>
@endif
</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Communication Centre')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Communication Centre</h1><p class="sos-page-subtitle">Announcements, circulars, class notices and messages — with delivery status per recipient.</p></div>
@can('communication.create')<x-sos-button href="{{ route('communication.create') }}" icon="plus">New Message</x-sos-button>@endcan</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card>
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><select name="type" class="sos-input" onchange="this.form.submit()"><option value="">All types</option>@foreach(['announcement' => 'Announcement', 'circular' => 'Circular', 'notice' => 'Notice', 'message' => 'Message'] as $k => $label)<option value="{{ $k }}" {{ request('type') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="sos-input" onchange="this.form.submit()"><option value="">All statuses</option>@foreach(['draft' => 'Draft', 'scheduled' => 'Scheduled', 'queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed'] as $k => $label)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-6 d-flex gap-2"><x-sos-button href="{{ route('communication.templates') }}" variant="secondary">Templates</x-sos-button><x-sos-button href="{{ route('communication.providers') }}" variant="secondary">Providers</x-sos-button><x-sos-button href="{{ route('notification-rules.index') }}" variant="secondary">Notification Rules</x-sos-button></div>
</form>
@if($messages->isEmpty())<x-sos-empty-state icon="message-square" title="No messages yet" description="Send your first announcement, circular or class notice." />@else
<x-sos-table :headers="['Subject', 'Type', 'Audience', 'Channels', 'Status', 'Sent', '']">
@foreach($messages as $message)<tr>
<td><a href="{{ route('communication.show', $message) }}">{{ $message->subject }}</a></td>
<td>{{ ucfirst($message->type) }}</td>
<td>{{ ucfirst(str_replace('_', ' ', $message->audience_type)) }}</td>
<td>{{ implode(', ', $message->channels ?? []) }}</td>
<td><x-sos-badge variant="{{ $message->status === 'sent' ? 'success' : ($message->status === 'failed' ? 'danger' : 'neutral') }}">{{ ucfirst($message->status) }}</x-sos-badge></td>
<td>{{ $message->sent_at?->format('d M Y H:i') ?? ($message->scheduled_at?->format('d M Y H:i') ?? '—') }}</td>
<td><a class="sos-btn sos-btn-secondary sos-btn-sm" href="{{ route('communication.show', $message) }}">View</a></td>
</tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$messages" /></div>
@endif
</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Providers & Channels')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Providers']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Providers & Channels</h1><p class="sos-page-subtitle">Connection status for every channel. Email works locally via the log mailer; SMS, WhatsApp and Push need a provider.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
@foreach($channels as $key => $ch)
<x-sos-card title="{{ ucfirst($key) }}" subtitle="Provider: {{ $ch['provider'] ?? '—' }}{{ $ch['sender'] ? ' · Sender: '.$ch['sender'] : '' }}">
<p><x-sos-badge variant="{{ $ch['configured'] ? 'success' : 'danger' }}">{{ $ch['configured'] ? 'Connected' : 'Not connected' }}</x-sos-badge></p>
@if($key === 'email')<p class="text-muted small">Email uses the configured Laravel mailer (log driver locally — messages are written to the application log). Set MAIL_* in the environment for real delivery.</p>@endif
@if($key !== 'email' && ! $ch['configured'])<p class="text-muted small">No {{ strtoupper($key) }} provider is connected. Messages on this channel are logged as failed with this reason until a provider is configured.</p>@endif
@if($ch['errors']->isNotEmpty())<p class="fw-semibold small mb-1">Recent errors</p><ul class="small text-muted mb-0">@foreach($ch['errors'] as $e)<li>{{ $e->created_at?->format('d M Y H:i') }} — {{ $e->error }}</li>@endforeach</ul>@endif
</x-sos-card>
@endforeach
</div>
@can('communication.manage')
<x-sos-card title="Provider settings" subtitle="API keys are never stored here — pasting a key only marks the provider configured; the key itself must live in the server environment.">
<form method="POST" action="{{ route('communication.providers.update') }}">
@csrf @method('PUT')
<div class="row g-3">
<div class="col-md-4"><x-sos-input label="SMS provider" name="sms_provider" :value="old('sms_provider')" hint="e.g. MSG91, Twilio" /></div>
<div class="col-md-4"><x-sos-input label="SMS sender ID" name="sms_sender" :value="old('sms_sender')" /></div>
<div class="col-md-4"><x-sos-input label="SMS API key (not stored)" name="sms_api_key" type="password" /></div>
<div class="col-md-4"><x-sos-input label="WhatsApp provider" name="whatsapp_provider" :value="old('whatsapp_provider')" hint="e.g. WhatsApp Business API" /></div>
<div class="col-md-4"><x-sos-input label="WhatsApp sender number" name="whatsapp_sender" :value="old('whatsapp_sender')" /></div>
<div class="col-md-4"><x-sos-input label="WhatsApp API key (not stored)" name="whatsapp_api_key" type="password" /></div>
<div class="col-md-4"><x-sos-input label="Push provider" name="push_provider" :value="old('push_provider')" hint="e.g. Firebase Cloud Messaging" /></div>
<div class="col-md-4"><x-sos-input label="Push API key (not stored)" name="push_api_key" type="password" /></div>
</div>
<div class="mt-3"><x-sos-button type="submit" icon="check">Save Provider Settings</x-sos-button></div>
</form>
</x-sos-card>
@endcan
@endsection

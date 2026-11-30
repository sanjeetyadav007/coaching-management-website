@extends('layouts.app')
@section('title', 'New Message')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'New Message']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">New Message</h1><p class="sos-page-subtitle">Send an announcement, circular, notice or individual message. Scheduled messages are queued and delivered on time.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Message">
<form method="POST" action="{{ route('communication.store') }}">
@csrf
<div class="row g-3">
<div class="col-md-4"><label class="sos-label">Type *</label><select name="type" class="sos-input" required><option value="announcement">Announcement</option><option value="circular">Circular</option><option value="notice">Notice</option><option value="message" selected>Message</option></select></div>
<div class="col-md-4"><label class="sos-label">Audience *</label><select name="audience_type" class="sos-input" required><option value="all">Everyone in the school</option><option value="class">One class (students + parents)</option><option value="section">One section (students + parents)</option><option value="parents_of_class">Parents of a class</option><option value="teachers">All teachers</option><option value="user">One individual</option></select></div>
<div class="col-md-4"><label class="sos-label">Template (optional)</label><select name="message_template_id" class="sos-input"><option value="">— No template —</option>@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->category }})</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Class</label><select name="class_id" class="sos-input"><option value="">—</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Section</label><select name="section_id" class="sos-input"><option value="">—</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->schoolClass?->name }} — {{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Individual recipient</label><select name="recipient_user_id" class="sos-input"><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Send at (leave blank to send now)</label><input type="datetime-local" name="scheduled_at" class="sos-input" value="{{ old('scheduled_at') }}"></div>
<div class="col-12"><x-sos-input label="Subject" name="subject" :required="true" /></div>
<div class="col-12"><x-sos-input label="Message" name="body" type="textarea" :required="true" hint="Placeholders from a template (e.g. {student_name}) are kept as written in bulk messages." /></div>
<div class="col-12"><label class="sos-label">Channels *</label><div class="d-flex gap-3 flex-wrap">
@foreach(['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push'] as $ch => $label)<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="channels[]" value="{{ $ch }}" {{ in_array($ch, ['in_app']) ? 'checked' : '' }}> {{ $label }}</label>@endforeach
</div><p class="text-muted small mt-1">SMS, WhatsApp and Push are integration-ready only — no provider is connected, so those attempts are logged as failed until a provider is configured.</p></div>
</div>
<div class="mt-3 d-flex gap-2"><x-sos-button type="submit" icon="send">Send / Schedule</x-sos-button><x-sos-button href="{{ route('communication.index') }}" variant="secondary">Cancel</x-sos-button></div>
</form>
</x-sos-card>
@endsection

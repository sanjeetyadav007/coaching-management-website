@extends('layouts.app')
@section('title', 'Message Template')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Templates', 'url' => route('communication.templates')], ['label' => 'Template']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $template->id ? 'Edit Template' : 'New Template' }}</h1><p class="sos-page-subtitle">Placeholders: {student_name}, {amount}, {due_date}, {days_overdue}, {exam_name}, {percentage}, {grade}, {receipt_no}, {homework_title}, {date}.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card>
<form method="POST" action="{{ $template->id ? route('communication.templates.update', $template) : route('communication.templates.store') }}">
@csrf @if($template->id) @method('PUT') @endif
<x-sos-input label="Name" name="name" :value="$template->name" :required="true" />
<div class="row g-3">
<div class="col-md-6"><label class="sos-label">Category *</label><select name="category" class="sos-input" required>@foreach(['announcement' => 'Announcement', 'circular' => 'Circular', 'notice' => 'Notice', 'fee' => 'Fee', 'exam' => 'Exam', 'attendance' => 'Attendance', 'general' => 'General'] as $k => $label)<option value="{{ $k }}" {{ $template->category === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Channel *</label><select name="channel" class="sos-input" required>@foreach(['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push'] as $k => $label)<option value="{{ $k }}" {{ $template->channel === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
</div>
<x-sos-input label="Subject" name="subject" :value="$template->subject" />
<x-sos-input label="Body" name="body" type="textarea" :value="$template->body" :required="true" />
<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="is_active" value="1" {{ $template->is_active ?? true ? 'checked' : '' }}> Active</label>
<div class="mt-3 d-flex gap-2"><x-sos-button type="submit" icon="check">Save Template</x-sos-button><x-sos-button href="{{ route('communication.templates') }}" variant="secondary">Cancel</x-sos-button></div>
</form>
</x-sos-card>
@endsection

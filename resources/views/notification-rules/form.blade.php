@extends('layouts.app')
@section('title', 'Notification Rule')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Notification Rules', 'url' => route('notification-rules.index')], ['label' => 'Rule']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $rule->id ? 'Edit Rule' : 'New Notification Rule' }}</h1><p class="sos-page-subtitle">Templates support placeholders: {student_name}, {amount}, {due_date}, {days_overdue}, {exam_name}, {percentage}, {grade}, {receipt_no}, {homework_title}, {date}.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card>
<form method="POST" action="{{ $rule->id ? route('notification-rules.update', $rule) : route('notification-rules.store') }}">
@csrf @if($rule->id) @method('PUT') @endif
<x-sos-input label="Rule name" name="name" :value="$rule->name" :required="true" />
<div class="row g-3">
<div class="col-md-6"><label class="sos-label">Event *</label><select name="event" class="sos-input" required>@foreach(['student.absent' => 'Student absent', 'fee.due' => 'Fee due', 'fee.overdue' => 'Fee overdue', 'payment.successful' => 'Payment successful', 'result.published' => 'Result published', 'homework.assigned' => 'Homework assigned', 'leave.approved' => 'Leave approved', 'admission.approved' => 'Admission approved'] as $k => $label)<option value="{{ $k }}" {{ $rule->event === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Notify *</label><select name="action" class="sos-input" required>@foreach(['parent' => 'Parent / Guardian', 'student' => 'Student', 'class_teacher' => 'Class teacher', 'employee' => 'Employee', 'user' => 'The user in the event'] as $k => $label)<option value="{{ $k }}" {{ $rule->action === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Minimum days overdue (fee.overdue only)</label><input type="number" name="min_days_overdue" class="sos-input" min="0" max="365" value="{{ $rule->conditions['min_days_overdue'] ?? '' }}"></div>
<div class="col-md-6"><label class="sos-label">Channels *</label><div class="d-flex gap-3 flex-wrap pt-2">@foreach(['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push'] as $ch => $label)<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="channels[]" value="{{ $ch }}" {{ in_array($ch, $rule->channels ?? ['in_app']) ? 'checked' : '' }}> {{ $label }}</label>@endforeach</div></div>
</div>
<x-sos-input label="Title template (blank = default for the event)" name="title_template" :value="$rule->title_template" />
<x-sos-input label="Body template (blank = default for the event)" name="body_template" type="textarea" :value="$rule->body_template" />
<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="is_active" value="1" {{ $rule->is_active ?? true ? 'checked' : '' }}> Active</label>
<div class="mt-3 d-flex gap-2"><x-sos-button type="submit" icon="check">Save Rule</x-sos-button><x-sos-button href="{{ route('notification-rules.index') }}" variant="secondary">Cancel</x-sos-button></div>
</form>
</x-sos-card>
@endsection

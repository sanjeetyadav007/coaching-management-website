@extends('layouts.app')
@section('title', 'Automation Rule')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Automation', 'url' => route('automation.index')], ['label' => 'Rule']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $rule->id ? 'Edit Rule' : 'New Automation Rule' }}</h1><p class="sos-page-subtitle">Trigger + conditions + actions. Failed runs can be retried from the execution history.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card>
<form method="POST" action="{{ $rule->id ? route('automation.update', $rule) : route('automation.store') }}">
@csrf @if($rule->id) @method('PUT') @endif
<x-sos-input label="Rule name" name="name" :value="$rule->name" :required="true" />
<div class="row g-3">
<div class="col-md-6"><label class="sos-label">Trigger *</label><select name="trigger" class="sos-input" required>@foreach(['attendance_below_threshold' => 'Attendance below threshold', 'fee_overdue' => 'Fee overdue', 'admission_approved' => 'Admission approved', 'leave_approved' => 'Leave approved', 'student_passed' => 'Student passed the year'] as $k => $label)<option value="{{ $k }}" {{ $rule->trigger === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="sos-label">Actions *</label><div class="d-flex gap-3 flex-wrap pt-2">@foreach(['notify_class_teacher' => 'Notify class teacher', 'notify_parent' => 'Notify parent', 'send_fee_reminder' => 'Send fee reminder', 'create_enrolment' => 'Create enrolment', 'update_leave_balance' => 'Update leave balance', 'mark_promotion_eligible' => 'Mark promotion-eligible'] as $a => $label)<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="actions[]" value="{{ $a }}" {{ in_array($a, $rule->actions ?? []) ? 'checked' : '' }}> {{ $label }}</label>@endforeach</div></div>
<div class="col-md-4"><label class="sos-label">Attendance threshold %</label><input type="number" name="threshold" class="sos-input" min="0" max="100" value="{{ $rule->conditions['threshold'] ?? '' }}"></div>
<div class="col-md-4"><label class="sos-label">Minimum days overdue</label><input type="number" name="min_days_overdue" class="sos-input" min="0" max="365" value="{{ $rule->conditions['min_days_overdue'] ?? '' }}"></div>
<div class="col-md-4"><label class="sos-label">Minimum pass %</label><input type="number" name="min_percentage" class="sos-input" min="0" max="100" value="{{ $rule->conditions['min_percentage'] ?? '' }}"></div>
</div>
<label class="d-flex gap-1 align-items-center mt-3"><input type="checkbox" name="is_active" value="1" {{ $rule->is_active ?? true ? 'checked' : '' }}> Active</label>
<div class="mt-3 d-flex gap-2"><x-sos-button type="submit" icon="check">Save Rule</x-sos-button><x-sos-button href="{{ route('automation.index') }}" variant="secondary">Cancel</x-sos-button></div>
</form>
</x-sos-card>
@endsection

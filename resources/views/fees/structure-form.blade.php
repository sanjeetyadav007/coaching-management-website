@extends('layouts.app')
@section('title', $structure?->exists ? 'Edit Fee Structure' : 'New Fee Structure')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fee Structures', 'url' => route('fees.structures.index')], ['label' => $structure?->exists ? 'Edit' : 'New']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $structure?->exists ? 'Edit fee structure' : 'New fee structure' }}</h1><p class="sos-page-subtitle">Student-specific beats section, section beats class, class beats whole-school.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Fee structure">
@if($structure?->exists)
<form method="POST" action="{{ route('fees.structures.update', $structure) }}">@csrf @method('PUT')
<div class="row g-3"><div class="col-md-4"><label class="form-label">Amount (₹)</label><input name="amount_rupees" type="number" step="0.01" min="0" class="sos-input" required value="{{ \App\Support\Money::fromPaise((int)$structure->amount_paise) }}"></div>
<div class="col-md-2"><label class="form-label">Due day</label><input name="due_day" type="number" min="1" max="28" class="sos-input" value="{{ $structure->due_day }}"></div>
<div class="col-md-3"><label class="form-label">Late fee type</label><select name="late_fee_type" class="sos-input"><option value="none" {{ $structure->late_fee_type === 'none' ? 'selected' : '' }}>None</option><option value="flat" {{ $structure->late_fee_type === 'flat' ? 'selected' : '' }}>Flat</option><option value="per_day" {{ $structure->late_fee_type === 'per_day' ? 'selected' : '' }}>Per day</option><option value="percentage" {{ $structure->late_fee_type === 'percentage' ? 'selected' : '' }}>Percentage</option></select></div>
<div class="col-md-3"><label class="form-label">Late fee (₹ / %)</label><input name="late_fee_rupees" type="number" step="0.01" min="0" class="sos-input" value="{{ \App\Support\Money::fromPaise((int)$structure->late_fee_amount_paise) }}"></div>
<div class="col-md-3"><label class="form-label">Late fee %</label><input name="late_fee_percent" type="number" step="0.01" min="0" max="100" class="sos-input" value="{{ $structure->late_fee_percent }}"></div>
<div class="col-md-3"><label class="form-label">Grace days</label><input name="grace_days" type="number" min="0" max="90" class="sos-input" value="{{ $structure->grace_days }}"></div>
<div class="col-md-3"><label class="form-label">Active</label><select name="is_active" class="sos-input"><option value="1" {{ $structure->is_active ? 'selected' : '' }}>Yes</option><option value="0" {{ ! $structure->is_active ? 'selected' : '' }}>No</option></select></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save changes</x-sos-button></div></form>
@else
<form method="POST" action="{{ route('fees.structures.store') }}">@csrf
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Fee head</label><select name="fee_head_id" class="sos-input" required><option value="">Select…</option>@foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Academic session</label><select name="academic_session_id" class="sos-input" required>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $s->is_current ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Plan</label><select name="plan" class="sos-input" required>@foreach(\App\Models\FeeStructure::PLANS as $p)<option value="{{ $p }}">{{ ucfirst($p) }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Class (optional)</label><select name="class_id" class="sos-input"><option value="">Whole school</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Section (optional)</label><select name="section_id" class="sos-input"><option value="">—</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->class?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Student (optional, overrides all)</label><select name="student_id" class="sos-input"><option value="">—</option>@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Amount (₹)</label><input name="amount_rupees" type="number" step="0.01" min="0" class="sos-input" required></div>
<div class="col-md-2"><label class="form-label">Due day of month</label><input name="due_day" type="number" min="1" max="28" class="sos-input" value="10"></div>
<div class="col-md-2"><label class="form-label">Installments</label><input name="installments" type="number" min="1" max="12" class="sos-input" value="1"></div>
<div class="col-md-4"><label class="form-label">First due date (annual / one-time)</label><input name="first_due_date" type="date" class="sos-input"></div>
<div class="col-md-3"><label class="form-label">Late fee type</label><select name="late_fee_type" class="sos-input"><option value="none">None</option><option value="flat">Flat</option><option value="per_day">Per day</option><option value="percentage">Percentage of outstanding</option></select></div>
<div class="col-md-3"><label class="form-label">Late fee amount (₹)</label><input name="late_fee_rupees" type="number" step="0.01" min="0" class="sos-input" value="0"></div>
<div class="col-md-3"><label class="form-label">Late fee %</label><input name="late_fee_percent" type="number" step="0.01" min="0" max="100" class="sos-input" value="0"></div>
<div class="col-md-3"><label class="form-label">Grace days</label><input name="grace_days" type="number" min="0" max="90" class="sos-input" value="0"></div>
</div>
<div class="mt-3"><x-sos-card title="Custom-plan installments (only for the Custom plan)" subtitle="Each row becomes one demand in its due month.">
<div class="row g-2">@for($i = 0; $i < 4; $i++)<div class="col-md-6"><label class="form-label">Installment {{ $i + 1 }} due date</label><input name="installment_rows[{{ $i }}][due_date]" type="date" class="sos-input"></div><div class="col-md-6"><label class="form-label">Installment {{ $i + 1 }} amount (₹)</label><input name="installment_rows[{{ $i }}][amount_rupees]" type="number" step="0.01" min="0" class="sos-input"></div>@endfor</div>
</x-sos-card></div>
<div class="mt-2"><x-sos-button type="submit" variant="primary">Create structure</x-sos-button></div></form>
@endif
</x-sos-card>
@endsection

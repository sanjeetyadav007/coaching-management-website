@extends('layouts.app')
@section('title', 'Payroll Statutory Settings')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Payroll', 'url' => route('payroll.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Payroll Statutory Settings</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Statutory rates — editable by an admin">
<p class="text-muted">Legal rates change; they live here, not in code. New payroll runs use these values.</p>
<form method="POST" action="{{ route('payroll.settings.update') }}">@csrf @method('PUT')
<x-sos-input label="Provident Fund rate (% of basic)" name="payroll_pf_rate" type="number" step="0.01" :value="$values['payroll_pf_rate']" required />
<x-sos-input label="ESI rate (% of gross)" name="payroll_esi_rate" type="number" step="0.01" :value="$values['payroll_esi_rate']" required />
<x-sos-input label="ESI threshold (paise — monthly gross up to which ESI applies)" name="payroll_esi_threshold_paise" type="number" :value="$values['payroll_esi_threshold_paise']" required />
<x-sos-input label="Professional Tax (paise / month)" name="payroll_professional_tax_paise" type="number" :value="$values['payroll_professional_tax_paise']" required />
<x-sos-input label="Standard deduction (paise / year)" name="payroll_standard_deduction_paise" type="number" :value="$values['payroll_standard_deduction_paise']" required />
<x-sos-input label="TDS slabs (JSON: [{upto: annual paise or null, rate: %}])" name="payroll_tds_slabs" type="textarea" :value="$values['payroll_tds_slabs']" required />
<x-sos-button type="submit" variant="primary">Save settings</x-sos-button></form></x-sos-card>
@endsection

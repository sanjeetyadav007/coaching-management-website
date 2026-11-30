@extends('layouts.app')
@section('title', 'Staff Appraisals')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Staff Appraisals</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New appraisal">
@can('hr.create')<form method="POST" action="{{ route('hr.appraisals.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="employee_id" class="sos-input" required><option value="">Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="period" class="sos-input" placeholder="Period (e.g. 2026-27)" required></div>
<div class="col-md-2"><input name="rating" type="number" step="0.1" min="0" max="10" class="sos-input" placeholder="Rating /10"></div>
<div class="col-md-2"><select name="reviewer_employee_id" class="sos-input"><option value="">Reviewer</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="draft">Draft</option><option value="submitted">Submitted</option><option value="approved">Approved</option></select></div>
<div class="col-md-6"><input name="strengths" class="sos-input" placeholder="Strengths"></div>
<div class="col-md-5"><input name="improvements" class="sos-input" placeholder="Areas to improve"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Save</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Appraisals">
@if($appraisals->isEmpty())<x-sos-empty-state icon="star" title="No appraisals yet" description="Record staff performance reviews here." />@else
<x-sos-table :headers="['Employee', 'Period', 'Rating', 'Reviewer', 'Status']">
@foreach($appraisals as $a)<tr><td>{{ $a->employee?->fullName() ?? '—' }}</td><td>{{ $a->period }}</td><td>{{ $a->rating ?? '—' }}</td><td>{{ $a->reviewer?->fullName() ?? '—' }}</td><td>{{ ucfirst($a->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$appraisals" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Resignations & Exits')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Resignations & Exits</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Record resignation / exit">
@can('hr.create')<form method="POST" action="{{ route('hr.exits.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="employee_id" class="sos-input" required><option value="">Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="resignation_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="last_working_date" type="date" class="sos-input"></div>
<div class="col-md-2"><select name="type" class="sos-input"><option value="resignation">Resignation</option><option value="termination">Termination</option><option value="retirement">Retirement</option></select></div>
<div class="col-md-2"><input name="reason" class="sos-input" placeholder="Reason"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Record</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Exits">
@if($exits->isEmpty())<x-sos-empty-state icon="log-out" title="No exits recorded" description="Resignations, terminations and retirements are tracked here with clearance." />@else
<x-sos-table :headers="['Employee', 'Type', 'Resigned', 'Last working day', 'Status', 'Clearance', '']">
@foreach($exits as $x)<tr><td>{{ $x->employee?->fullName() ?? '—' }}</td><td>{{ ucfirst($x->type) }}</td><td>{{ $x->resignation_date->format('d M Y') }}</td><td>{{ $x->last_working_date?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($x->status) }}</td><td>{{ ucfirst($x->clearance_status) }}</td>
<td class="text-end">@can('hr.approve')@if($x->status === 'pending')<form method="POST" action="{{ route('hr.exits.review', $x) }}" class="d-inline">@csrf<input type="hidden" name="status" value="approved"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>@endif
@if($x->status === 'approved')<form method="POST" action="{{ route('hr.exits.review', $x) }}" class="d-inline">@csrf<input type="hidden" name="status" value="completed"><input type="hidden" name="clearance_status" value="cleared"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Complete & clear</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$exits" /></div>@endif</x-sos-card>
@endsection

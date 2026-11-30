@extends('layouts.app')
@section('title', 'Recruitment')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Recruitment']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Recruitment</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New job posting">
@can('hr.create')<form method="POST" action="{{ route('hr.jobs.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="title" class="sos-input" placeholder="Job title" required></div>
<div class="col-md-2"><select name="department_id" class="sos-input"><option value="">Department</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="designation_id" class="sos-input"><option value="">Designation</option>@foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->title }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="vacancies" type="number" min="1" value="1" class="sos-input" required></div>
<div class="col-md-2"><input name="closing_date" type="date" class="sos-input"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Post</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Job postings">
@if($jobs->isEmpty())<x-sos-empty-state icon="briefcase" title="No job postings" description="Post a vacancy to start collecting applications." />@else
<x-sos-table :headers="['Title', 'Department', 'Designation', 'Vacancies', 'Status', 'Closing', '']">
@foreach($jobs as $j)<tr><td>{{ $j->title }}</td><td>{{ $j->department?->name ?? '—' }}</td><td>{{ $j->designation?->title ?? '—' }}</td><td>{{ $j->vacancies }}</td><td>{{ ucfirst($j->status) }}</td><td>{{ $j->closing_date?->format('d M Y') ?? '—' }}</td>
<td class="text-end"><a href="{{ route('hr.jobs.show', $j) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$jobs" /></div>@endif</x-sos-card>
@endsection

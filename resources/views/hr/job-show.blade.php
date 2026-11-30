@extends('layouts.app')
@section('title', $job->title)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Recruitment', 'url' => route('hr.jobs')], ['label' => $job->title]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $job->title }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Job details"><p><strong>Department:</strong> {{ $job->department?->name ?? '—' }} &nbsp; <strong>Designation:</strong> {{ $job->designation?->title ?? '—' }} &nbsp; <strong>Vacancies:</strong> {{ $job->vacancies }} &nbsp; <strong>Status:</strong> {{ ucfirst($job->status) }} &nbsp; <strong>Closing:</strong> {{ $job->closing_date?->format('d M Y') ?? '—' }}</p><p>{{ $job->description ?? '' }}</p></x-sos-card>
<x-sos-card title="Record an application">
@can('hr.create')<form method="POST" action="{{ route('hr.applications.store', $job) }}" enctype="multipart/form-data" class="row g-2">@csrf
<div class="col-md-3"><input name="applicant_name" class="sos-input" placeholder="Applicant name" required></div>
<div class="col-md-3"><input name="email" type="email" class="sos-input" placeholder="Email" required></div>
<div class="col-md-2"><input name="phone" class="sos-input" placeholder="Phone"></div>
<div class="col-md-2"><input name="resume" type="file" class="sos-input"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Record</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Applications">
@if($job->applications->isEmpty())<x-sos-empty-state icon="users" title="No applications yet" description="Applications and interview tracking appear here." />@else
<x-sos-table :headers="['Applicant', 'Email', 'Phone', 'Status', 'Interviews', '']">
@foreach($job->applications as $a)<tr><td>{{ $a->applicant_name }}</td><td>{{ $a->email }}</td><td>{{ $a->phone ?? '—' }}</td><td>{{ ucfirst($a->status) }}</td><td>{{ $a->interviews->count() }}</td>
<td class="text-end">@can('hr.edit')<form method="POST" action="{{ route('hr.applications.status', $a) }}" class="d-inline">@csrf<select name="status" class="sos-input d-inline-block w-auto" onchange="this.form.submit()">@foreach(['applied','shortlisted','interviewed','selected','rejected'] as $st)<option value="{{ $st }}" {{ $a->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></form>@endcan</td></tr>
<tr><td colspan="6"><form method="POST" action="{{ route('hr.interviews.store', $a) }}" class="row g-2">@csrf
<div class="col-md-3"><input name="scheduled_at" type="datetime-local" class="sos-input" required></div>
<div class="col-md-2"><select name="mode" class="sos-input"><option value="in-person">In-person</option><option value="video">Video</option><option value="phone">Phone</option></select></div>
<div class="col-md-5"><input name="feedback" class="sos-input" placeholder="Feedback (optional)"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Schedule interview</x-sos-button></div></form>
@foreach($a->interviews as $i)<p class="mb-0 mt-1"><small>Interview {{ $i->scheduled_at->format('d M Y, h:i A') }} ({{ $i->mode }}) — {{ ucfirst($i->status) }}{{ $i->rating ? ' — rating '.$i->rating.'/10' : '' }}{{ $i->feedback ? ' — '.$i->feedback : '' }}</small></p>@endforeach</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection

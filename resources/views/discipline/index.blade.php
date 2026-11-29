@extends('layouts.app')
@section('title', 'Discipline & Wellbeing')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Discipline & Wellbeing']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Discipline & Wellbeing</h1><p class="sos-page-subtitle">Behaviour records, incidents, disciplinary actions and counselling. Restricted notes are visible only to senior staff.</p></div>@can('discipline.create')<x-sos-button href="{{ route('discipline.create') }}" variant="primary" icon="plus">New record</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Behaviour records">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="type" class="sos-input"><option value="">All types</option><option value="positive" {{ request('type') === 'positive' ? 'selected' : '' }}>Positive</option><option value="incident" {{ request('type') === 'incident' ? 'selected' : '' }}>Incident</option><option value="disciplinary" {{ request('type') === 'disciplinary' ? 'selected' : '' }}>Disciplinary</option><option value="counselling" {{ request('type') === 'counselling' ? 'selected' : '' }}>Counselling</option></select></div>
<div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option><option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option><option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In review</option><option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option><option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option></select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($records->isEmpty())<x-sos-empty-state icon="shield-alert" title="No behaviour records" description="Record positive behaviour, incidents and actions here." />@else
<x-sos-table :headers="['Date', 'Student', 'Type', 'Category', 'Severity', 'Status', 'Restricted', '']">
@foreach($records as $r)<tr><td>{{ $r->incident_date->format('d M Y') }}</td><td><a href="{{ route('discipline.show', $r) }}">{{ $r->student?->fullName() }}</a></td><td>{{ ucfirst($r->type) }}</td><td>{{ $r->category ?? '—' }}</td><td>{{ ucfirst($r->severity) }}</td><td>{{ ucfirst(str_replace('_', ' ', $r->status)) }}</td><td>{{ $r->is_restricted ? 'Yes' : 'No' }}</td><td class="text-end"><a href="{{ route('discipline.show', $r) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$records" /></div>@endif</x-sos-card>
@endsection

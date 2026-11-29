@extends('layouts.app')
@section('title', 'Lesson Plans')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Lesson Plans']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Lesson Plans</h1><p class="sos-page-subtitle">Teacher lesson plans linked to syllabus chapters.</p></div>@can('academics.create')<x-sos-button href="{{ route('academics.lesson-plans.create') }}" variant="primary" icon="plus">New lesson plan</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Lesson plans">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option><option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option><option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option><option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option></select></div>
<div class="col-md-3"><select name="subject_id" class="sos-input"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($plans->isEmpty())<x-sos-empty-state icon="clipboard-list" title="No lesson plans yet" description="Create the first lesson plan." />@else
<x-sos-table :headers="['Date', 'Topic', 'Subject', 'Class', 'Section', 'Status', '']">
@foreach($plans as $p)<tr><td>{{ $p->plan_date->format('d M Y') }}</td><td>{{ $p->topic }}</td><td>{{ $p->subject?->name ?? '—' }}</td><td>{{ $p->schoolClass?->name ?? '—' }}</td><td>{{ $p->section?->name ?? '—' }}</td><td>{{ ucfirst($p->status) }}</td>
<td class="text-end">@can('academics.edit')<a href="{{ route('academics.lesson-plans.edit', $p) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
@can('academics.approve')<form method="POST" action="{{ route('academics.lesson-plans.status', $p) }}" class="d-inline">@csrf<input type="hidden" name="status" value="approved"><button class="sos-btn sos-btn-secondary sos-btn-sm">Approve</button></form>@endcan
@can('academics.delete')<form method="POST" action="{{ route('academics.lesson-plans.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Delete this plan?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$plans" /></div>@endif</x-sos-card>
@endsection

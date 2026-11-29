@extends('layouts.app')
@section('title', 'Learning Objectives')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Learning Objectives']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Learning Objectives</h1><p class="sos-page-subtitle">What students should know or be able to do, per subject and chapter.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Learning objectives">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="subject_id" class="sos-input"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($objectives->isEmpty())<x-sos-empty-state icon="target" title="No learning objectives yet" description="Add objectives below." />@else
<x-sos-table :headers="['Code', 'Objective', 'Subject', 'Class', 'Chapter', '']">
@foreach($objectives as $o)<tr><td>{{ $o->code ?? '—' }}</td><td>{{ $o->description }}</td><td>{{ $o->subject?->name ?? '—' }}</td><td>{{ $o->schoolClass?->name ?? '—' }}</td><td>{{ $o->chapter?->title ?? '—' }}</td>
<td class="text-end">@can('academics.delete')<form method="POST" action="{{ route('academics.objectives.destroy', $o) }}" class="d-inline" onsubmit="return confirm('Delete this objective?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$objectives" /></div>@endif</x-sos-card>
@can('academics.create')
<x-sos-card title="Add learning objective" class="mt-3">
<form method="POST" action="{{ route('academics.objectives.store') }}">@csrf
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Subject *</label><select name="subject_id" class="sos-input" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Class</label><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Chapter</label><select name="syllabus_chapter_id" class="sos-input"><option value="">None</option>@foreach($chapters as $ch)<option value="{{ $ch->id }}">{{ $ch->title }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label">Code</label><input name="code" class="sos-input" maxlength="50" placeholder="LO-1"></div>
<div class="col-md-10"><label class="form-label">Objective *</label><input name="description" class="sos-input" required maxlength="2000" placeholder="Students will be able to…"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Add objective</x-sos-button></div></form></x-sos-card>
@endcan
@endsection

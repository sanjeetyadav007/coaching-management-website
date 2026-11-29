@extends('layouts.app')
@section('title', 'Academic Progress')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Academic Progress']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Academic Progress</h1><p class="sos-page-subtitle">Syllabus completion per student and subject.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Progress records">
@if($rows->isEmpty())<x-sos-empty-state icon="trending-up" title="No progress recorded yet" description="Record syllabus completion below." />@else
<x-sos-table :headers="['Student', 'Subject', 'Term', 'Completed', 'Progress', 'Remarks']">
@foreach($rows as $r)<tr><td>{{ $r->student?->fullName() }}</td><td>{{ $r->subject?->name ?? '—' }}</td><td>{{ $r->term }}</td><td>{{ $r->syllabus_completed }} / {{ $r->syllabus_total }}</td><td>{{ $r->syllabus_total ? round($r->syllabus_completed / $r->syllabus_total * 100) : 0 }}%</td><td>{{ $r->remarks ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$rows" /></div>@endif</x-sos-card>
@can('academics.create')
<x-sos-card title="Record progress" class="mt-3">
<form method="POST" action="{{ route('academics.progress.store') }}">@csrf
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Student *</label><select name="student_id" class="sos-input" required><option value="">Select student</option>@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Subject *</label><select name="subject_id" class="sos-input" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Term *</label><input name="term" value="Term 1" class="sos-input" required maxlength="50"></div>
<div class="col-md-3"><label class="form-label">Total chapters *</label><input type="number" name="syllabus_total" value="0" min="0" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Completed *</label><input type="number" name="syllabus_completed" value="0" min="0" class="sos-input" required></div>
<div class="col-md-6"><label class="form-label">Remarks</label><input name="remarks" class="sos-input" maxlength="1000"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save progress</x-sos-button></div></form></x-sos-card>
@endcan
@endsection

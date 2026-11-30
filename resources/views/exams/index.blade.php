@extends('layouts.app')
@section('title', 'Examinations')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Examinations</h1><p class="sos-page-subtitle">Exam categories, schedules, marks, results and report cards.</p></div>@can('exams.create')<x-sos-button href="{{ route('exams.create') }}" variant="primary">New exam</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Exams">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><input name="search" class="sos-input" placeholder="Search exams" value="{{ request('search') }}"></div>
<div class="col-md-3"><select name="exam_category_id" class="sos-input"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" {{ request('exam_category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['draft','scheduled','ongoing','completed','published'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $cl)<option value="{{ $cl->id }}" {{ request('class_id') == $cl->id ? 'selected' : '' }}>{{ $cl->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($exams->isEmpty())<x-sos-empty-state icon="file-text" title="No exams yet" description="Create an exam, add subjects and schedule, then enter marks." />@else
<x-sos-table :headers="['Exam', 'Category', 'Class', 'Dates', 'Status', '']">
@foreach($exams as $e)<tr>
<td>{{ $e->name }}</td><td>{{ $e->category?->name ?? '—' }}</td><td>{{ $e->schoolClass?->name ?? '—' }}{{ $e->section ? ' – '.$e->section->name : '' }}</td>
<td>{{ $e->start_date?->format('d M Y') }} – {{ $e->end_date?->format('d M Y') }}</td>
<td><x-sos-badge>{{ ucfirst($e->status) }}</x-sos-badge></td>
<td class="text-end"><a href="{{ route('exams.show', $e) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a> <a href="{{ route('exams.results', $e) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Results</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$exams" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Syllabus')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Syllabus']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Syllabus</h1><p class="sos-page-subtitle">Chapter-wise syllabus per subject and class.</p></div>@can('academics.create')<x-sos-button href="{{ route('academics.chapters.create') }}" variant="primary" icon="plus">New chapter</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Syllabus chapters">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-4"><select name="subject_id" class="sos-input"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($chapters->isEmpty())<x-sos-empty-state icon="book-open" title="No syllabus chapters yet" description="Add chapters per subject and class." />@else
<x-sos-table :headers="['#', 'Chapter', 'Subject', 'Class', 'Status', '']">
@foreach($chapters as $ch)<tr><td>{{ $ch->sort_order }}</td><td>{{ $ch->title }}</td><td>{{ $ch->subject?->name ?? '—' }}</td><td>{{ $ch->schoolClass?->name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $ch->status)) }}</td>
<td class="text-end">@can('academics.edit')<a href="{{ route('academics.chapters.edit', $ch) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
@can('academics.delete')<form method="POST" action="{{ route('academics.chapters.destroy', $ch) }}" class="d-inline" onsubmit="return confirm('Delete this chapter?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$chapters" /></div>@endif</x-sos-card>
@endsection

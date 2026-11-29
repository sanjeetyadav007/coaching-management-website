@extends('layouts.app')
@section('title', 'Homework & Assignments')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Homework & Assignments']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Homework & Assignments</h1><p class="sos-page-subtitle">Class-wise homework with due dates, submissions and grading. Parents see only their children's homework.</p></div>@can('homework.create')<x-sos-button href="{{ route('homework.create') }}" variant="primary" icon="plus">Assign homework</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if($pending > 0)<div class="alert alert-warning">You have {{ $pending }} pending submission(s).</div>@endif
<x-sos-card title="Homework">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="subject_id" class="sos-input"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option><option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option><option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option></select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($homeworks->isEmpty())<x-sos-empty-state icon="book-open" title="No homework yet" description="Teachers assign homework per class and subject." />@else
<x-sos-table :headers="['Title', 'Subject', 'Class', 'Assigned', 'Due', 'Submissions', 'Status', '']">
@foreach($homeworks as $h)<tr><td><a href="{{ route('homework.show', $h) }}">{{ $h->title }}</a></td><td>{{ $h->subject?->name ?? '—' }}</td><td>{{ $h->schoolClass?->name }} {{ $h->section?->name ?? '' }}</td><td>{{ $h->assigned_date->format('d M Y') }}</td><td>{{ $h->due_date->format('d M Y') }}</td><td>{{ $h->submissions()->count() }}</td><td>{{ ucfirst($h->status) }}</td>
<td class="text-end">@can('homework.edit')<a href="{{ route('homework.edit', $h) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$homeworks" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Class Diaries')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Class Diaries']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Class Diaries</h1><p class="sos-page-subtitle">Daily record of what was taught in each section.</p></div>@can('academics.create')<x-sos-button href="{{ route('academics.diaries.create') }}" variant="primary" icon="plus">New diary entry</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Class diaries">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="section_id" class="sos-input"><option value="">All sections</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ request('section_id') == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($diaries->isEmpty())<x-sos-empty-state icon="notebook-pen" title="No diary entries yet" description="Record what was taught each day." />@else
<x-sos-table :headers="['Date', 'Section', 'Subject', 'Topic', '']">
@foreach($diaries as $d)<tr><td>{{ $d->diary_date->format('d M Y') }}</td><td>{{ $d->section?->schoolClass?->name }} {{ $d->section?->name }}</td><td>{{ $d->subject?->name ?? '—' }}</td><td>{{ $d->topic }}</td>
<td class="text-end">@can('academics.edit')<a href="{{ route('academics.diaries.edit', $d) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
@can('academics.delete')<form method="POST" action="{{ route('academics.diaries.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$diaries" /></div>@endif</x-sos-card>
@endsection

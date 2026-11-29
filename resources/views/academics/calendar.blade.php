@extends('layouts.app')
@section('title', 'Academic Calendar')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Academic Calendar']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Academic Calendar</h1><p class="sos-page-subtitle">Holidays and school events for the session.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-md-7"><x-sos-card title="Holidays">
@if($holidays->isEmpty())<x-sos-empty-state icon="calendar" title="No holidays recorded" description="Add holidays below." />@else
<x-sos-table :headers="['Holiday', 'From', 'To', 'Type', '']">
@foreach($holidays as $h)<tr><td>{{ $h->title }}</td><td>{{ $h->date_from->format('d M Y') }}</td><td>{{ $h->date_to?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($h->type) }}</td>
<td class="text-end">@can('academics.delete')<form method="POST" action="{{ route('academics.holidays.destroy', $h) }}" class="d-inline" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$holidays" /></div>@endif</x-sos-card></div>
<div class="col-md-5">
@can('academics.create')
<x-sos-card title="Add holiday / calendar entry">
<form method="POST" action="{{ route('academics.holidays.store') }}">@csrf
<div class="row g-3"><div class="col-12"><label class="form-label">Title *</label><input name="title" class="sos-input" required maxlength="255"></div>
<div class="col-md-6"><label class="form-label">From *</label><input type="date" name="date_from" class="sos-input" required></div>
<div class="col-md-6"><label class="form-label">To</label><input type="date" name="date_to" class="sos-input"></div>
<div class="col-md-6"><label class="form-label">Type *</label><select name="type" class="sos-input"><option value="holiday">Holiday</option><option value="vacation">Vacation</option><option value="exam">Exam</option><option value="event">Event</option></select></div>
<div class="col-12"><label class="form-label">Description</label><textarea name="description" class="sos-input" rows="2"></textarea></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Add entry</x-sos-button></div></form></x-sos-card>
@endcan
<x-sos-card title="School events" class="mt-3">
@if($events->isEmpty())<x-sos-empty-state icon="calendar" title="No school events" description="Events are created from Settings / Events." />@else
<x-sos-table :headers="['Event', 'Date']">@foreach($events as $e)<tr><td>{{ $e->title }}</td><td>{{ $e->event_date->format('d M Y') }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
</div>
@endsection

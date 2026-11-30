@extends('layouts.app')
@section('title', 'Allocate Bed — ' . ($hostel->name))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Hostel', 'url' => route('hostel.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Allocate Bed — {{ $hostel->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Allocate a bed">
@if($beds->isEmpty())<x-sos-empty-state icon="bed-double" title="No vacant beds" description="All beds in this hostel are occupied or under maintenance." />@else
<form method="POST" action="{{ route('hostel.allocate', $hostel) }}" class="row g-2">@csrf
<div class="col-md-5"><select name="student_id" class="sos-input" required><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_no }})</option>@endforeach</select></div>
<div class="col-md-5"><select name="hostel_bed_id" class="sos-input" required><option value="">Vacant bed</option>@foreach($beds as $b)<option value="{{ $b->id }}">Room {{ $b->room?->room_no }} — {{ $b->bed_no }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Allocate</x-sos-button></div></form>@endif
<p class="text-muted mt-2">Capacity is enforced: a bed already occupied, or a room at full capacity, cannot be allocated.</p></x-sos-card>
@endsection

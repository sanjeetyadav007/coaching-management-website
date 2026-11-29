@extends('layouts.app')
@section('title', 'New Rollover')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'New Rollover']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">New Rollover</h1><p class="sos-page-subtitle">Map each current class to its next-session class. Students in unmapped classes are retained, not moved.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Rollover">
<form method="POST" action="{{ route('rollover.store') }}">@csrf
<div class="row g-3 mb-3"><div class="col-md-6"><label class="form-label">From session *</label><select name="from_session_id" class="sos-input" required><option value="">Select session</option>@foreach($sessions as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_date->format('Y') }}–{{ $s->end_date->format('Y') }})</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">To session *</label><select name="to_session_id" class="sos-input" required><option value="">Select session</option>@foreach($sessions as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_date->format('Y') }}–{{ $s->end_date->format('Y') }})</option>@endforeach</select></div></div>
<x-sos-table :headers="['Current class', 'Promote to']">
@foreach($classes as $c)<tr><td>{{ $c->name }}</td><td><select name="mapping[{{ $c->id }}]" class="sos-input"><option value="">Retain (no promotion)</option>@foreach($classes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></td></tr>@endforeach
</x-sos-table>
<p class="text-muted small mt-2">For every promoted student a history row is written first (old class, section, session and attendance %), so historical records are never overwritten. A rollover for the same session pair can only run once.</p>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Run rollover</x-sos-button> <a href="{{ route('rollover.index') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection

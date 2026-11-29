@extends('layouts.app')
@section('title', 'Behaviour Record')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Behaviour Record']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Behaviour Record</h1><p class="sos-page-subtitle">Incident detail, follow-ups and counselling.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ $record->student?->fullName() }} — {{ ucfirst($record->type) }}">
<p><strong>Date:</strong> {{ $record->incident_date->format('d M Y') }} · <strong>Severity:</strong> {{ ucfirst($record->severity) }} · <strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $record->status)) }} · <strong>Category:</strong> {{ $record->category ?? '—' }}</p>
<p>{{ $record->description }}</p>
@if($record->action_taken)<p><strong>Action taken:</strong> {{ $record->action_taken }}</p>@endif
@if($record->is_restricted)
<div class="alert alert-warning">@if($canSeeRestricted)<strong>Restricted note:</strong> {{ $record->restricted_note }}@else<strong>Restricted note:</strong> This note is restricted to senior staff.@endif</div>
@endif
<div class="d-flex gap-2">
@can('discipline.edit')<form method="POST" action="{{ route('discipline.status', $record) }}">@csrf<select name="status" class="sos-input" onchange="this.form.submit()"><option value="open" {{ $record->status === 'open' ? 'selected' : '' }}>Open</option><option value="in_review" {{ $record->status === 'in_review' ? 'selected' : '' }}>In review</option><option value="resolved" {{ $record->status === 'resolved' ? 'selected' : '' }}>Resolved</option><option value="closed" {{ $record->status === 'closed' ? 'selected' : '' }}>Closed</option></select></form>@endcan
@can('discipline.edit')<form method="POST" action="{{ route('discipline.notify', $record) }}">@csrf<button class="sos-btn sos-btn-secondary">Log parent communication</button></form>@endcan
<span class="text-muted small align-self-center">Parent notified: {{ $record->parent_notified ? 'Yes' : 'No' }}</span></div>
</x-sos-card>
<div class="row g-3 mt-3">
<div class="col-md-6"><x-sos-card title="Follow-ups">
@if($record->followUps->isEmpty())<p class="text-muted">No follow-ups yet.</p>@else
<x-sos-table :headers="['Date', 'Note', 'Status', '']">@foreach($record->followUps as $f)<tr><td>{{ $f->follow_up_date->format('d M Y') }}</td><td>{{ $f->note }}</td><td>{{ ucfirst($f->status) }}</td><td>@if($f->status === 'pending')<form method="POST" action="{{ route('discipline.follow-ups.done', $f) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm">Mark done</button></form>@endif</td></tr>@endforeach</x-sos-table>@endif
@can('discipline.edit')
<form method="POST" action="{{ route('discipline.follow-ups.store', $record) }}" class="mt-3">@csrf
<div class="row g-2"><div class="col-md-4"><input type="date" name="follow_up_date" class="sos-input" required></div><div class="col-md-6"><input name="note" class="sos-input" required maxlength="2000" placeholder="Follow-up note"></div><div class="col-md-2"><x-sos-button type="submit" variant="primary">Add</x-sos-button></div></div></form>@endcan
</x-sos-card></div>
<div class="col-md-6"><x-sos-card title="Counselling sessions">
@if($record->counsellingRecords->isEmpty())<p class="text-muted">No counselling sessions recorded.</p>@else
<x-sos-table :headers="['Date', 'Notes', 'Outcome', 'Follow-up']">@foreach($record->counsellingRecords as $c)<tr><td>{{ $c->session_date->format('d M Y') }}</td><td>{{ $c->notes }}</td><td>{{ $c->outcome ?? '—' }}</td><td>{{ $c->follow_up_date?->format('d M Y') ?? '—' }}</td></tr>@endforeach</x-sos-table>@endif
@can('discipline.edit')
<form method="POST" action="{{ route('discipline.counselling.store', $record) }}" class="mt-3">@csrf
<div class="row g-2"><div class="col-md-4"><input type="date" name="session_date" class="sos-input" required></div><div class="col-md-8"><input name="notes" class="sos-input" required maxlength="5000" placeholder="Session notes"></div><div class="col-md-6"><input name="outcome" class="sos-input" placeholder="Outcome"></div><div class="col-md-4"><input type="date" name="follow_up_date" class="sos-input"></div><div class="col-md-2"><x-sos-button type="submit" variant="primary">Add</x-sos-button></div></div></form>@endcan
</x-sos-card></div>
</div>
@endsection

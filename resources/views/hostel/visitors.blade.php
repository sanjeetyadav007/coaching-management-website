@extends('layouts.app')
@section('title', 'Hostel Visitors')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Hostel', 'url' => route('hostel.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Hostel Visitors</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Record a visitor">
@can('hostel.create')<form method="POST" action="{{ route('hostel.visitors.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="hostel_id" class="sos-input" required><option value="">Hostel</option>@foreach($hostels as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="student_id" class="sos-input" required><option value="">Student being visited</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="visitor_name" class="sos-input" placeholder="Visitor name" required></div>
<div class="col-md-2"><input name="visit_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="phone" class="sos-input" placeholder="Phone"></div>
<div class="col-md-6"><input name="purpose" class="sos-input" placeholder="Purpose"></div>
<div class="col-md-3"><input name="check_in" type="time" class="sos-input"></div>
<div class="col-md-3"><x-sos-button type="submit" variant="primary">Record visitor</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Visitor log">
@if($visitors->isEmpty())<x-sos-empty-state icon="users" title="No visitors recorded" description="Visitor records appear here." />@else
<x-sos-table :headers="['Visitor', 'Student', 'Hostel', 'Date', 'Check-in', 'Check-out', 'Purpose']">
@foreach($visitors as $v)<tr><td>{{ $v->visitor_name }}</td><td>{{ $v->student?->fullName() ?? '—' }}</td><td>{{ $v->hostel?->name ?? '—' }}</td><td>{{ $v->visit_date->format('d M Y') }}</td><td>{{ $v->check_in ?? '—' }}</td><td>{{ $v->check_out ?? '—' }}</td><td>{{ $v->purpose ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$visitors" /></div>@endif</x-sos-card>
@endsection

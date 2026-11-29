@extends('layouts.app')
@section('title', 'Session Rollover')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Session Rollover']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Session Rollover</h1><p class="sos-page-subtitle">Promote students into the next session. History is preserved before any student is moved.</p></div>@can('sessions.manage')<x-sos-button href="{{ route('rollover.create') }}" variant="primary" icon="plus">New rollover</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Promotion runs">
@if($runs->isEmpty())<x-sos-empty-state icon="arrow-right-circle" title="No rollover run yet" description="Run a rollover to promote a session's students into the next session." />@else
<x-sos-table :headers="['From', 'To', 'Promoted', 'Retained', 'Run on', '']">
@foreach($runs as $r)<tr><td>{{ $r->fromSession?->name }}</td><td>{{ $r->toSession?->name }}</td><td>{{ $r->students_promoted }}</td><td>{{ $r->students_retained }}</td><td>{{ $r->created_at->format('d M Y H:i') }}</td><td class="text-end"><a href="{{ route('rollover.show', $r) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Details</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$runs" /></div>@endif</x-sos-card>
@endsection

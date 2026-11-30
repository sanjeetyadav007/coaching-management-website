@extends('layouts.app')
@section('title', 'Integration error log')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Integrations', 'url' => route('integrations.index')], ['label' => 'Error log']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Integration error log</h1><p class="sos-page-subtitle">Every error recorded by an integration. Entries are append-only: they can be read, never edited or deleted.</p></div></div>
<x-sos-card title="Errors">
@if($logs->isEmpty())
    <p class="text-muted mb-0">No integration errors recorded.</p>
@else
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>When</th><th>Integration</th><th>Level</th><th>Message</th></tr></thead>
        <tbody>
        @foreach($logs as $log)
            <tr><td>{{ $log->created_at?->format('d M Y H:i') }}</td><td>{{ $log->integration }}</td><td>{{ $log->level }}</td><td>{{ $log->message }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="mt-3">{{ $logs->links() }}</div>
@endif
</x-sos-card>
@endsection

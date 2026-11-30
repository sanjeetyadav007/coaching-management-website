@extends('layouts.app')
@section('title', 'Reporting Centre')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Reporting Centre']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Reporting Centre</h1><p class="sos-page-subtitle">Every report is built from live records. Filter by date range, session, campus, class or section — then sort, print or export to PDF, Excel or CSV.</p></div></div>
@foreach($categories as $catKey => $catLabel)
@if(!empty($definitions[$catKey]))
<x-sos-card title="{{ $catLabel }}">
<div class="row g-3">
@foreach($definitions[$catKey] ?? [] as $def)
<div class="col-md-4"><a class="text-decoration-none" href="{{ route('reports.show', $def['key']) }}"><div class="sos-stat-card"><div class="min-w-0"><div class="sos-stat-label">{{ $def['label'] }}</div><div class="text-muted small">{{ $def['description'] }}</div></div></div></a></div>
@endforeach
</div>
</x-sos-card>
@endif
@endforeach
@endsection

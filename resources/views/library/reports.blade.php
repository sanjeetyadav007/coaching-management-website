@extends('layouts.app')
@section('title', 'Library Reports')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Library Reports</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Total copies" :value="$totalBooks" /></div>
<div class="col-md-3"><x-sos-stat-card label="Issued now" :value="$issuedNow" /></div>
<div class="col-md-3"><x-sos-stat-card label="Overdue books" :value="$overdue->count()" /></div>
<div class="col-md-3"><x-sos-stat-card label="Fines collected (paise)" :value="$finesTotal" /></div></div>
<x-sos-card title="Overdue books">
@if($overdue->isEmpty())<p class="text-muted">No overdue books.</p>@else
<x-sos-table :headers="['Book', 'Member', 'Due date', 'Days overdue']">
@foreach($overdue as $i)<tr><td>{{ $i->book?->title ?? '—' }}</td><td>{{ $i->member?->membership_no ?? '—' }}</td><td>{{ $i->due_date->format('d M Y') }}</td><td>{{ $i->due_date->diffInDays(now()) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Most issued books">
<x-sos-table :headers="['Book', 'Times issued']">
@foreach($topBooks as $b)<tr><td>{{ $b->title }}</td><td>{{ $b->issues_count }}</td></tr>@endforeach
</x-sos-table></x-sos-card>
@endsection

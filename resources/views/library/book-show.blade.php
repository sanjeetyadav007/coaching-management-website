@extends('layouts.app')
@section('title', $book->title)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $book->title }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Book details"><p><strong>Author:</strong> {{ $book->author ?? '—' }} &nbsp; <strong>ISBN:</strong> {{ $book->isbn ?? '—' }} &nbsp; <strong>Publisher:</strong> {{ $book->publisher ?? '—' }} &nbsp; <strong>Edition:</strong> {{ $book->edition ?? '—' }} &nbsp; <strong>Available:</strong> {{ $book->available_copies }} / {{ $book->total_copies }} &nbsp; <strong>Shelf:</strong> {{ $book->shelf_location ?? '—' }}</p></x-sos-card>
<x-sos-card title="Issue history">
@if($book->issues->isEmpty())<p class="text-muted">Never issued.</p>@else
<x-sos-table :headers="['Member', 'Issued', 'Due', 'Returned', 'Status', 'Fine']">
@foreach($book->issues as $i)<tr><td>{{ $i->member?->membership_no ?? '—' }}</td><td>{{ $i->issue_date->format('d M Y') }}</td><td>{{ $i->due_date->format('d M Y') }}</td><td>{{ $i->return_date?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($i->status) }}</td><td>{{ \App\Support\Money::format((int)$i->fine_paise) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection

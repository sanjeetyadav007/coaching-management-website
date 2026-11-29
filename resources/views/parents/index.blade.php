@extends('layouts.app')
@section('title', 'Parents')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Parents']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Parents &amp; guardians</h1><p class="sos-page-subtitle">Parent accounts, linked children, contact and communication preferences. A parent account sees only its own linked children.</p></div>
@can('parents.create')<x-sos-button href="{{ route('parents.create') }}" variant="primary" icon="user-plus">New parent</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card title="All parents">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="sos-input" placeholder="Search name / phone / email"></div>
    <div class="col-md-3 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button><a href="{{ route('parents.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Clear</a></div>
</form>
@if($parents->isEmpty())
    <x-sos-empty-state icon="users" title="No parents found" description="Create the first parent profile." />
@else
    <x-sos-table :headers="['Name', 'Phone', 'Email', 'Children', 'Account', 'Status', '']">
        @foreach($parents as $parent)
        <tr>
            <td>{{ $parent->fullName() }}</td>
            <td>{{ $parent->phone }}</td>
            <td>{{ $parent->email ?? '—' }}</td>
            <td>{{ $parent->students->count() }}</td>
            <td>{{ $parent->user ? 'Yes' : 'No' }}</td>
            <td><x-sos-badge variant="{{ $parent->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($parent->status) }}</x-sos-badge></td>
            <td class="text-end"><a href="{{ route('parents.show', $parent) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$parents" /></div>
@endif
</x-sos-card>
@endsection

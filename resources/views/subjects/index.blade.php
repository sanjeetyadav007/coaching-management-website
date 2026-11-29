@extends('layouts.app')
@section('title', 'Subjects')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Subjects']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Subjects</h1><p class="sos-page-subtitle">Subject master — allocated to classes from the Classes module.</p></div>
@can('subjects.create')<x-sos-button href="{{ route('subjects.create') }}" variant="primary" icon="plus">New subject</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Subjects">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="sos-input" placeholder="Search name / code"></div>
    <div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div>
</form>
@if($subjects->isEmpty())
    <x-sos-empty-state icon="book-open" title="No subjects found" description="Create the first subject." />
@else
    <x-sos-table :headers="['Name', 'Code', 'Type', 'Department', 'Classes', '']">
        @foreach($subjects as $subject)
        <tr>
            <td>{{ $subject->name }}</td>
            <td>{{ $subject->code }}</td>
            <td>{{ ucfirst($subject->type) }}</td>
            <td>{{ $subject->department?->name ?? '—' }}</td>
            <td>{{ $subject->classes->count() }}</td>
            <td class="text-end">@can('subjects.edit')<a href="{{ route('subjects.edit', $subject) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan</td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$subjects" /></div>
@endif
</x-sos-card>
@endsection

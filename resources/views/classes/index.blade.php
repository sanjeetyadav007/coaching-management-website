@extends('layouts.app')
@section('title', 'Classes & sections')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Classes & sections']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Classes &amp; sections</h1><p class="sos-page-subtitle">Nursery–Class 12 structure, session-wise. Capacity, sections, class teachers and subject allocation live here.</p></div>
@can('classes.create')<x-sos-button href="{{ route('classes.create') }}" variant="primary" icon="plus">New class</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Classes">
@if($classes->isEmpty())
    <x-sos-empty-state icon="book-open" title="No classes found" description="Create the first class for the session." />
@else
    <x-sos-table :headers="['Class', 'Session', 'Sections', 'Students', 'Capacity', 'Subjects', '']">
        @foreach($classes as $class)
        <tr>
            <td>{{ $class->name }}</td>
            <td>{{ $class->academicSession?->name ?? '—' }}</td>
            <td>{{ $class->sections->count() }}</td>
            <td>{{ $class->students_count }}</td>
            <td>{{ $class->capacity }}</td>
            <td>{{ $class->subjects->count() }}</td>
            <td class="text-end"><a href="{{ route('classes.show', $class) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$classes" /></div>
@endif
</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Academic sessions')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Academic sessions']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Academic sessions</h1><p class="sos-page-subtitle">One session is current at a time. Closing a session preserves all historical records.</p></div>
@can('sessions.create')<x-sos-button href="{{ route('sessions.create') }}" variant="primary" icon="plus">New session</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Sessions">
@if($sessions->isEmpty())
    <x-sos-empty-state icon="calendar" title="No sessions yet" description="Create the first academic session." />
@else
    <x-sos-table :headers="['Session', 'Start', 'End', 'Classes', 'Students', 'Status', '']">
        @foreach($sessions as $s)
        <tr>
            <td>{{ $s->name }} @if($s->is_current)<x-sos-badge variant="success">Current</x-sos-badge>@endif</td>
            <td>{{ optional($s->start_date)->format('d M Y') }}</td>
            <td>{{ optional($s->end_date)->format('d M Y') }}</td>
            <td>{{ $s->classes_count }}</td>
            <td>{{ $s->students_count }}</td>
            <td>{{ ucfirst($s->status) }}</td>
            <td class="text-end">
                @can('sessions.edit')<a href="{{ route('sessions.edit', $s) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
                @can('sessions.manage')
                @unless($s->is_current)<form action="{{ route('sessions.activate', $s) }}" method="POST" class="d-inline">@csrf<x-sos-button type="submit" variant="secondary" size="sm">Make current</x-sos-button></form>@endunless
                @if($s->status !== 'closed')<form action="{{ route('sessions.close', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Close this session? Historical records are preserved.')">@csrf<x-sos-button type="submit" variant="secondary" size="sm">Close</x-sos-button></form>@endif
                @endcan
            </td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$sessions" /></div>
@endif
</x-sos-card>
@endsection

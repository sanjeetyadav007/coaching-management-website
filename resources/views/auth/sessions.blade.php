@extends('layouts.app')
@section('title', 'My sessions')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'My sessions']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">My sessions</h1><p class="sos-page-subtitle">Every device signed in to your account. Revoke any session you do not recognise. Sessions expire after {{ config('session.lifetime') }} minutes of inactivity.</p></div>
<div><form action="{{ route('security.sessions.revoke-others') }}" method="POST" onsubmit="return confirm('Revoke all other sessions?')">@csrf<x-sos-button type="submit" variant="secondary" icon="log-out">Revoke all other sessions</x-sos-button></form></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card title="Active sessions">
@if($sessions->isEmpty())
    <x-sos-empty-state icon="monitor" title="No sessions found" description="Sign-in sessions are recorded here." />
@else
    <x-sos-table :headers="['Device / browser', 'IP address', 'Last activity', '']">
        @foreach($sessions as $session)
        <tr>
            <td>{{ \Illuminate\Support\Str::limit($session->user_agent ?? 'Unknown device', 80) }} @if($session->id === $currentId)<x-sos-badge variant="success">This device</x-sos-badge>@endif</td>
            <td>{{ $session->ip_address ?? '—' }}</td>
            <td>{{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</td>
            <td class="text-end">@if($session->id !== $currentId)<form action="{{ route('security.sessions.revoke', $session->id) }}" method="POST" class="d-inline">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Revoke</x-sos-button></form>@endif</td>
        </tr>
        @endforeach
    </x-sos-table>
@endif
</x-sos-card>
@endsection

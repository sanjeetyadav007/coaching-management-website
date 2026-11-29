@extends('layouts.app')
@section('title', 'Login history')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Login history']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Login history</h1><p class="sos-page-subtitle">Successful and failed sign-in attempts for your account, including MFA challenges and lockouts.</p></div></div>
<x-sos-card title="Sign-in attempts">
@if($histories->isEmpty())
    <x-sos-empty-state icon="history" title="No sign-in attempts recorded" description="Attempts are recorded from the next sign-in." />
@else
    <x-sos-table :headers="['When', 'Email', 'IP address', 'Device', 'Result']">
        @foreach($histories as $h)
        <tr>
            <td>{{ $h->created_at->format('d M Y, h:i A') }}</td>
            <td>{{ $h->email }}</td>
            <td>{{ $h->ip_address ?? '—' }}</td>
            <td>{{ \Illuminate\Support\Str::limit($h->user_agent ?? '—', 60) }}</td>
            <td>@if($h->successful)<x-sos-badge variant="success">Success{{ $h->mfa_required ? ' · MFA' : '' }}</x-sos-badge>@else<x-sos-badge variant="danger">Failed{{ $h->failure_reason ? ' · '.$h->failure_reason : '' }}</x-sos-badge>@endif</td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$histories" /></div>
@endif
</x-sos-card>
@endsection

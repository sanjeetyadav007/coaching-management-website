@extends('layouts.app')

@section('title', 'My profile')

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'My profile']]" />
@endsection

@section('content')
@php
    $user = $user ?? auth()->user();
    $roles = $roles ?? ($user->roles ?? collect());
@endphp

<div class="sos-page-header">
    <div>
        <h1 class="sos-page-title">My profile</h1>
        <p class="sos-page-subtitle">Your account details and assigned roles.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <x-sos-card title="Account">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="sos-avatar" style="width:3.2rem;height:3.2rem;font-size:1.1rem">
                    {{ strtoupper(collect(explode(' ', trim($user->name ?? '')))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) }}
                </span>
                <div>
                    <div class="fw-bold fs-5">{{ $user->name ?? '—' }}</div>
                    <div class="text-muted small">{{ $user->email ?? '—' }}</div>
                </div>
            </div>
            <dl class="row mb-0 small">
                <dt class="col-4 text-muted">Status</dt>
                <dd class="col-8"><x-sos-badge variant="{{ ($user->status ?? 'active') === 'active' ? 'success' : 'warning' }}">{{ ucfirst($user->status ?? 'active') }}</x-sos-badge></dd>
                <dt class="col-4 text-muted">Phone</dt>
                <dd class="col-8">{{ $user->phone ?? 'Not provided' }}</dd>
                <dt class="col-4 text-muted">Last login</dt>
                <dd class="col-8">{{ optional($user->last_login_at)->diffForHumans() ?? 'Not recorded' }}</dd>
                <dt class="col-4 text-muted">Member since</dt>
                <dd class="col-8">{{ optional($user->created_at)->format('d M Y') ?? '—' }}</dd>
            </dl>
            <div class="mt-3">
                <span class="sos-label">Roles</span>
                @if($roles->count())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($roles as $role)
                            <x-sos-badge variant="primary">{{ is_string($role) ? $role : ($role->name ?? $role) }}</x-sos-badge>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-0">No roles assigned yet. Ask an administrator to assign a role.</p>
                @endif
            </div>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-7">
        <x-sos-card title="Update details" subtitle="Change your display name and phone number.">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                @method('PUT')
                <x-sos-input label="Full name" name="name" :value="$user->name ?? ''" required />
                <x-sos-input label="Email address" name="email" type="email" :value="$user->email ?? ''" disabled hint="Email changes are handled by your administrator." />
                <x-sos-input label="Phone" name="phone" type="tel" :value="$user->phone ?? ''" />
                <div class="d-flex gap-2">
                    <x-sos-button type="submit" variant="primary" icon="save">Save changes</x-sos-button>
                    <x-sos-button variant="secondary" href="{{ route('dashboard') }}">Cancel</x-sos-button>
                </div>
            </form>
        </x-sos-card>
    </div>
</div>
@endsection

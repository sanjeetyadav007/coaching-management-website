@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'New user')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Users', 'url' => route('users.index')], ['label' => $user->exists ? 'Edit user' : 'New user']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $user->exists ? 'Edit user' : 'New user' }}</h1><p class="sos-page-subtitle">Assign roles to control what this account can do. Passwords need 8+ characters, mixed case and a number.</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-8">
<x-sos-card title="Account details">
<form action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" method="POST">
    @csrf @if($user->exists)@method('PUT')@endif
    <x-sos-input label="Full name" name="name" :value="$user->name" required />
    <x-sos-input label="Email address" name="email" type="email" :value="$user->email" required />
    <x-sos-input label="Phone" name="phone" :value="$user->phone" />
    <x-sos-input label="{{ $user->exists ? 'New password (leave blank to keep current)' : 'Password' }}" name="password" type="password" :required="!$user->exists" />
    <x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended']" :value="$user->status ?? 'active'" required />
    <div class="mb-3">
        <span class="sos-label">Roles</span>
        <div class="d-flex flex-wrap gap-3">
        @foreach($roles as $role)
            <label class="d-flex align-items-center gap-2"><input type="checkbox" name="roles[]" value="{{ $role->id }}" class="form-check-input m-0" @checked(in_array($role->id, $selectedRoles))> {{ $role->name }}</label>
        @endforeach
        </div>
        @error('roles')<div class="sos-error">{{ $message }}</div>@enderror
    </div>
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $user->exists ? 'Save changes' : 'Create user' }}</x-sos-button><a href="{{ route('users.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
</div></div>
@endsection

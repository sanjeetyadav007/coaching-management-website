@extends('layouts.app')
@section('title', $role->exists ? 'Edit role' : 'New role')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Roles & permissions', 'url' => route('roles.index')], ['label' => $role->exists ? 'Edit role' : 'New role']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $role->exists ? 'Edit role' : 'New role' }}</h1><p class="sos-page-subtitle">Custom roles pick permissions per module. System roles cannot be deleted.</p></div></div>
<x-sos-card title="Role details">
<form action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}" method="POST">
    @csrf @if($role->exists)@method('PUT')@endif
    <div class="row g-3">
        <div class="col-md-6"><x-sos-input label="Role name" name="name" :value="$role->name" required /></div>
        <div class="col-md-3"><x-sos-input label="Level (0–100)" name="level" type="number" :value="$role->level ?? 10" /></div>
        <div class="col-md-12"><x-sos-input label="Description" name="description" type="textarea" :value="$role->description" /></div>
    </div>
    <h3 class="fs-6 mt-2 mb-2">Permissions</h3>
    @foreach($permissions as $module => $perms)
    <div class="mb-3">
        <strong class="text-capitalize">{{ $module }}</strong>
        <div class="d-flex flex-wrap gap-3 mt-1">
        @foreach($perms as $perm)
            <label class="d-flex align-items-center gap-2 small"><input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="form-check-input m-0" @checked(in_array($perm->id, $selectedPermissions))> {{ $perm->action }}</label>
        @endforeach
        </div>
    </div>
    @endforeach
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $role->exists ? 'Save changes' : 'Create role' }}</x-sos-button><a href="{{ route('roles.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
@endsection

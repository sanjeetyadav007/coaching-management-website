@extends('layouts.app')
@section('title', 'Roles & permissions')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Roles & permissions']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Roles &amp; permissions</h1><p class="sos-page-subtitle">18 default roles with 9 permission levels per module. Permissions are enforced server-side on every route.</p></div>
<x-sos-button href="{{ route('roles.create') }}" variant="primary" icon="plus">New role</x-sos-button></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="All roles">
    <x-sos-table :headers="['Role', 'Level', 'Users', 'Permissions', 'System', '']">
        @foreach($roles as $role)
        <tr>
            <td><strong>{{ $role->name }}</strong><br><span class="text-muted small">{{ $role->description }}</span></td>
            <td>{{ $role->level }}</td>
            <td>{{ $role->users_count }}</td>
            <td>{{ $role->permissions_count }}</td>
            <td>{{ $role->is_system ? 'Yes' : 'No' }}</td>
            <td class="text-end"><a href="{{ route('roles.edit', $role) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>
            @unless($role->is_system)<form action="{{ route('roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Delete</x-sos-button></form>@endunless</td>
        </tr>
        @endforeach
    </x-sos-table>
</x-sos-card>
@endsection

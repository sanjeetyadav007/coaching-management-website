@extends('layouts.app')
@section('title', 'Users')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Users']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Users</h1><p class="sos-page-subtitle">Accounts, roles and activation status. Deactivated users cannot sign in.</p></div>
@can('users.create')<x-sos-button href="{{ route('users.create') }}" variant="primary" icon="user-plus">New user</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="All users">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="sos-input" placeholder="Search name or email"></div>
    <div class="col-md-3"><select name="role" class="sos-select"><option value="">All roles</option>@foreach($roles as $role)<option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="status" class="sos-select"><option value="">All statuses</option>@foreach(['active','inactive','suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button><a href="{{ route('users.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Clear</a></div>
</form>
@if($users->isEmpty())
    <x-sos-empty-state icon="users" title="No users found" description="Try a different filter, or create the first user." />
@else
    <x-sos-table :headers="['Name', 'Email', 'Roles', 'Status', 'Last login', '']">
        @foreach($users as $user)
        <tr>
            <td>{{ $user->name }}</td>
            <td>{{ $user->email }}</td>
            <td>@foreach($user->roles as $role)<x-sos-badge variant="primary">{{ $role->name }}</x-sos-badge> @endforeach</td>
            <td><x-sos-badge variant="{{ $user->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($user->status) }}</x-sos-badge></td>
            <td>{{ optional($user->last_login_at)->diffForHumans() ?? 'Never' }}</td>
            <td class="text-end">
                @can('users.edit')<a href="{{ route('users.edit', $user) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
                @can('users.manage')
                <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline">@csrf<x-sos-button type="submit" variant="secondary" size="sm">{{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}</x-sos-button></form>
                @endcan
            </td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$users" /></div>
@endif
</x-sos-card>
@endsection

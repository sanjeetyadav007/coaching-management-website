@extends('layouts.app')
@section('title', 'Notification Rules')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Notification Rules']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Notification Rules</h1><p class="sos-page-subtitle">Event-based rules: when something happens in the school, the configured recipient is notified on the chosen channels.</p></div>
<div class="d-flex gap-2">@can('communication.create')<x-sos-button href="{{ route('notification-rules.create') }}" icon="plus">New Rule</x-sos-button>@endcan <x-sos-button href="{{ route('notification-rules.logs') }}" variant="secondary">Delivery Log</x-sos-button> <x-sos-button href="{{ route('notification-rules.preferences') }}" variant="secondary">My Preferences</x-sos-button></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card>
@if($rules->isEmpty())<x-sos-empty-state icon="bell-ring" title="No notification rules" description="Rules fire automatically — for example, an absent student notifies the parent." />@else
<x-sos-table :headers="['Rule', 'Event', 'Notify', 'Channels', 'Active', '']">
@foreach($rules as $rule)<tr><td>{{ $rule->name }}</td><td>{{ $rule->event }}</td><td>{{ ucfirst(str_replace('_', ' ', $rule->action)) }}</td><td>{{ implode(', ', $rule->channels ?? []) }}</td><td>{{ $rule->is_active ? 'Yes' : 'No' }}</td>
<td class="d-flex gap-2">@can('communication.edit')<a class="sos-btn sos-btn-secondary sos-btn-sm" href="{{ route('notification-rules.edit', $rule) }}">Edit</a><form method="POST" action="{{ route('notification-rules.toggle', $rule) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">{{ $rule->is_active ? 'Disable' : 'Enable' }}</button></form>@endcan @can('communication.delete')<form method="POST" action="{{ route('notification-rules.destroy', $rule) }}" onsubmit="return confirm('Delete this rule?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm" type="submit">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$rules" /></div>
@endif
</x-sos-card>
@endsection

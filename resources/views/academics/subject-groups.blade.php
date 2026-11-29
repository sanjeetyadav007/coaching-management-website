@extends('layouts.app')
@section('title', 'Subject Groups')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Subject Groups']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Subject Groups</h1><p class="sos-page-subtitle">Group subjects — e.g. Languages, Sciences, Humanities.</p></div>@can('academics.create')<x-sos-button href="{{ route('academics.groups.create') }}" variant="primary" icon="plus">New group</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Subject groups">
@if($groups->isEmpty())<x-sos-empty-state icon="layers" title="No subject groups yet" description="Create a group, then assign subjects to it from the Subjects module." />@else
<x-sos-table :headers="['Name', 'Description', 'Subjects', '']">
@foreach($groups as $g)<tr><td>{{ $g->name }}</td><td>{{ $g->description ?? '—' }}</td><td>{{ $g->subjects_count }}</td>
<td class="text-end">@can('academics.edit')<a href="{{ route('academics.groups.edit', $g) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
@can('academics.delete')<form method="POST" action="{{ route('academics.groups.destroy', $g) }}" class="d-inline" onsubmit="return confirm('Delete this group?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$groups" /></div>@endif</x-sos-card>
@endsection

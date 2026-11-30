@extends('layouts.app')
@section('title', 'Message Templates')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Templates']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Message Templates</h1><p class="sos-page-subtitle">Reusable message bodies with placeholders such as {student_name}, {amount}, {due_date}, {exam_name}.</p></div>
@can('communication.create')<x-sos-button href="{{ route('communication.templates.create') }}" icon="plus">New Template</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card>
@if($templates->isEmpty())<x-sos-empty-state icon="file-text" title="No templates yet" description="Create a template to reuse announcements, reminders and circulars." />@else
<x-sos-table :headers="['Name', 'Category', 'Channel', 'Subject', 'Active', '']">
@foreach($templates as $t)<tr><td>{{ $t->name }}</td><td>{{ ucfirst($t->category) }}</td><td>{{ ucfirst(str_replace('_', ' ', $t->channel)) }}</td><td>{{ $t->subject ?? '—' }}</td><td>{{ $t->is_active ? 'Yes' : 'No' }}</td>
<td class="d-flex gap-2">@can('communication.edit')<a class="sos-btn sos-btn-secondary sos-btn-sm" href="{{ route('communication.templates.edit', $t) }}">Edit</a>@endcan @can('communication.delete')<form method="POST" action="{{ route('communication.templates.destroy', $t) }}" onsubmit="return confirm('Delete this template?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm" type="submit">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$templates" /></div>
@endif
</x-sos-card>
@endsection

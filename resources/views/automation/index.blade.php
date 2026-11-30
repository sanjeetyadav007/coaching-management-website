@extends('layouts.app')
@section('title', 'Automation Rules')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Communication Centre', 'url' => route('communication.index')], ['label' => 'Automation']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Workflow Automation</h1><p class="sos-page-subtitle">Configurable rules: when a trigger fires and the conditions hold, the actions run — and every run is recorded.</p></div>
<div class="d-flex gap-2">@can('automation.create')<x-sos-button href="{{ route('automation.create') }}" icon="plus">New Rule</x-sos-button>@endcan <x-sos-button href="{{ route('automation.runs') }}" variant="secondary">Execution History</x-sos-button></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card>
@if($rules->isEmpty())<x-sos-empty-state icon="workflow" title="No automation rules" description="For example: attendance below 75% notifies the class teacher and the parent." />@else
<x-sos-table :headers="['Rule', 'Trigger', 'Actions', 'Active', '']">
@foreach($rules as $rule)<tr><td>{{ $rule->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $rule->trigger)) }}</td><td>{{ implode(', ', array_map(fn ($a) => ucfirst(str_replace('_', ' ', $a)), $rule->actions ?? [])) }}</td><td>{{ $rule->is_active ? 'Yes' : 'No' }}</td>
<td class="d-flex gap-2">@can('automation.edit')<a class="sos-btn sos-btn-secondary sos-btn-sm" href="{{ route('automation.edit', $rule) }}">Edit</a><form method="POST" action="{{ route('automation.toggle', $rule) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">{{ $rule->is_active ? 'Disable' : 'Enable' }}</button></form>@endcan @can('automation.manage')@if(in_array($rule->trigger, ['fee_overdue', 'attendance_below_threshold'], true))<form method="POST" action="{{ route('automation.run-now', $rule) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Run now</button></form>@endif @endcan @can('automation.delete')<form method="POST" action="{{ route('automation.destroy', $rule) }}" onsubmit="return confirm('Delete this rule?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm" type="submit">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$rules" /></div>
@endif
</x-sos-card>
@if($recentRuns->isNotEmpty())
<x-sos-card title="Recent executions">
<x-sos-table :headers="['When', 'Rule', 'Trigger', 'Status', 'Summary']">
@foreach($recentRuns as $run)<tr><td>{{ $run->executed_at?->format('d M Y H:i') ?? $run->created_at?->format('d M Y H:i') }}</td><td>{{ $run->rule?->name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $run->trigger_event)) }}</td><td><x-sos-badge variant="{{ $run->status === 'success' ? 'success' : ($run->status === 'failed' ? 'danger' : 'neutral') }}">{{ ucfirst($run->status) }}</x-sos-badge></td><td class="small">{{ $run->summary ?? $run->error ?? '—' }}</td></tr>@endforeach
</x-sos-table>
</x-sos-card>
@endif
@endsection

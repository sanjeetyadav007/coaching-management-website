@extends('layouts.app')
@section('title', 'Automation Runs')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Automation', 'url' => route('automation.index')], ['label' => 'Execution History']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Automation Execution History</h1><p class="sos-page-subtitle">Every rule run, its outcome, and failures with retry.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card>
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input" onchange="this.form.submit()"><option value="">All statuses</option>@foreach(['success' => 'Success', 'failed' => 'Failed', 'partial' => 'Partial'] as $k => $label)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div></form>
@if($runs->isEmpty())<x-sos-empty-state icon="history" title="No executions yet" description="Runs appear here when a rule fires." />@else
<x-sos-table :headers="['When', 'Rule', 'Trigger', 'Status', 'Attempts', 'Summary / Error', '']">
@foreach($runs as $run)<tr><td>{{ $run->executed_at?->format('d M Y H:i') ?? $run->created_at?->format('d M Y H:i') }}</td><td>{{ $run->rule?->name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $run->trigger_event)) }}</td><td><x-sos-badge variant="{{ $run->status === 'success' ? 'success' : ($run->status === 'failed' ? 'danger' : 'neutral') }}">{{ ucfirst($run->status) }}</x-sos-badge></td><td>{{ $run->attempts }}</td><td class="small">{{ $run->summary ?? '' }}@if($run->error)<br><span class="text-danger">{{ $run->error }}</span>@endif @if($run->next_retry_at)<br><span class="text-muted">Retry at {{ $run->next_retry_at->format('d M Y H:i') }}</span>@endif</td>
<td>@can('automation.manage')@if($run->status !== 'success')<form method="POST" action="{{ route('automation.runs.retry', $run) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Retry</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$runs" /></div>
@endif
</x-sos-card>
@endsection

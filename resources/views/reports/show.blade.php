@extends('layouts.app')
@section('title', 'Report')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Reporting Centre', 'url' => route('reports.index')], ['label' => $definition['label']]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $definition['label'] }}</h1><p class="sos-page-subtitle">{{ $definition['description'] }}</p></div>
<div class="d-flex gap-2"><button class="sos-btn sos-btn-secondary" onclick="window.print()">Print</button>
@can('reports.export')<a class="sos-btn sos-btn-secondary" href="{{ route('reports.show', $definition['key'], array_merge(request()->query(), ['format' => 'csv'])) }}">Export CSV</a><a class="sos-btn sos-btn-secondary" href="{{ route('reports.show', $definition['key'], array_merge(request()->query(), ['format' => 'xlsx'])) }}">Export Excel</a><a class="sos-btn sos-btn-secondary" href="{{ route('reports.show', $definition['key'], array_merge(request()->query(), ['format' => 'pdf'])) }}">Export PDF</a>@endcan</div></div>
<x-sos-card>
<form method="GET" class="row g-2 mb-3">
<div class="col-md-2"><select name="academic_session_id" class="sos-input"><option value="">All sessions</option>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ ($filters['academic_session_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="campus_id" class="sos-input"><option value="">All campuses</option>@foreach($campuses as $c)<option value="{{ $c->id }}" {{ ($filters['campus_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ ($filters['class_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="section_id" class="sos-input"><option value="">All sections</option>@foreach($sections as $s)<option value="{{ $s->id }}" {{ ($filters['section_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->schoolClass?->name }} — {{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="from" type="date" class="sos-input" value="{{ $filters['from'] ?? '' }}"></div>
<div class="col-md-2"><input name="to" type="date" class="sos-input" value="{{ $filters['to'] ?? '' }}"></div>
<div class="col-md-2"><input name="month" type="month" class="sos-input" value="{{ $filters['month'] ?? '' }}"></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="">Any status</option>@foreach(['active' => 'Active', 'approved' => 'Approved', 'pending' => 'Pending', 'paid' => 'Paid', 'verified' => 'Verified', 'issued' => 'Issued', 'overdue' => 'Overdue', 'low_stock' => 'Low stock'] as $k => $label)<option value="{{ $k }}" {{ ($filters['status'] ?? '') === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="exam_id" class="sos-input"><option value="">All exams</option>@foreach($exams as $e)<option value="{{ $e->id }}" {{ ($filters['exam_id'] ?? '') == $e->id ? 'selected' : '' }}>{{ $e->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="sort" class="sos-input"><option value="">Default order</option>@foreach($definition['headings'] as $h)<option value="{{ $h[0] }}" {{ ($filters['sort'] ?? '') === $h[0] ? 'selected' : '' }}>Sort by {{ $h[1] }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="dir" class="sos-input"><option value="asc" {{ ($filters['dir'] ?? 'asc') === 'asc' ? 'selected' : '' }}>Ascending</option><option value="desc" {{ ($filters['dir'] ?? '') === 'desc' ? 'selected' : '' }}>Descending</option></select></div>
<div class="col-md-12 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button><x-sos-button href="{{ route('reports.show', $definition['key']) }}" variant="secondary">Clear</x-sos-button></div>
</form>
<p class="text-muted small">{{ $rows->total() }} row(s)@if(!empty($summary['rows'])) · this page {{ $rows->count() }}@endif</p>
@if($rows->isEmpty())<x-sos-empty-state icon="bar-chart-3" title="No rows for these filters" description="Adjust the date range, session, class or section — or add records in the relevant module." />@else
<x-sos-table :headers="$headingLabels">
@foreach($rows as $row)<tr>@foreach($definition['headings'] as $h)<td>{{ $row[$h[0]] ?? '—' }}</td>@endforeach</tr>@endforeach
</x-sos-table>
<div class="mt-3"><x-sos-pagination :paginator="$rows" /></div>
@endif
</x-sos-card>
@endsection

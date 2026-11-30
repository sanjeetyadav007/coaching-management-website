@extends('layouts.app')
@section('title', 'Grading Scales')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => 'Grading Scales']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Grading Scales</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@foreach($scales as $scale)<x-sos-card title="{{ $scale->name }} {{ $scale->is_default ? '(default)' : '' }}">
<x-sos-table :headers="['From %', 'To %', 'Grade', 'Grade point', 'Remarks']">
@foreach($scale->bands as $b)<tr><td>{{ $b->min_percentage }}</td><td>{{ $b->max_percentage }}</td><td>{{ $b->grade }}</td><td>{{ $b->grade_point }}</td><td>{{ $b->remarks ?? '—' }}</td></tr>@endforeach
</x-sos-table>
@if(! $scale->is_default)
@can('exams.approve')
<form method="POST" action="{{ route('exams.grading-scales.default', $scale) }}" class="mt-2">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Make default</button></form>
@endcan
@endif
</x-sos-card>@endforeach
<x-sos-card title="Add a grading scale">
@can('exams.create')<form method="POST" action="{{ route('exams.grading-scales.store') }}">@csrf
<x-sos-input label="Scale name" name="name" required />
<p class="text-muted">Enter grade bands (one per line): <code>min%, max%, grade, grade point</code> — e.g. <code>91,100,A1,10</code>.</p>
<x-sos-input label="Bands (one per line)" name="bands_text" type="textarea" hint="One band per line: min%, max%, grade, grade point" />
<p class="text-muted">Bands are submitted as separate fields below; use the first four rows or add more in code. This form accepts the standard 8-band CBSE-style set.</p>
<div class="row">@foreach(range(0,7) as $i)<div class="col-md-3 mb-2"><input name="bands[{{ $i }}][min_percentage]" type="number" step="0.01" class="sos-input" placeholder="Min %" value="{{ $defaultBands[$i]['min_percentage'] ?? '' }}"><input name="bands[{{ $i }}][max_percentage]" type="number" step="0.01" class="sos-input mt-1" placeholder="Max %" value="{{ $defaultBands[$i]['max_percentage'] ?? '' }}"><input name="bands[{{ $i }}][grade]" class="sos-input mt-1" placeholder="Grade" value="{{ $defaultBands[$i]['grade'] ?? '' }}"><input name="bands[{{ $i }}][grade_point]" type="number" step="0.1" class="sos-input mt-1" placeholder="Grade point" value="{{ $defaultBands[$i]['grade_point'] ?? '' }}"></div>@endforeach</div>
<x-sos-button type="submit" variant="primary">Save scale</x-sos-button></form>@endcan</x-sos-card>
@endsection

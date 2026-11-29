@extends('layouts.app')
@section('title', 'Fee Heads')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Fee Heads']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Fee Heads</h1><p class="sos-page-subtitle">Configurable fee heads: admission, tuition, monthly, annual, transport, hostel and more.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-8"><x-sos-card title="Fee heads">
@if($heads->isEmpty())<x-sos-empty-state icon="wallet" title="No fee heads yet" description="Add the fee heads your school charges." />@else
<x-sos-table :headers="['Name', 'Code', 'Category', 'Active', '']">
@foreach($heads as $h)<tr><td>{{ $h->name }}</td><td>{{ $h->code }}</td><td>{{ ucfirst($h->category) }}</td><td>{{ $h->is_active ? 'Yes' : 'No' }}</td>
<td class="text-end">@can('fees.delete')<form method="POST" action="{{ route('fees.heads.destroy', $h) }}" class="d-inline" onsubmit="return confirm('Delete this fee head?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$heads" /></div>@endif</x-sos-card></div>
<div class="col-lg-4">@can('fees.edit')<x-sos-card title="Add fee head">
<form method="POST" action="{{ route('fees.heads.store') }}">@csrf
<div class="mb-2"><label class="form-label">Name</label><input name="name" class="sos-input" required maxlength="100" placeholder="e.g. Tuition Fee"></div>
<div class="mb-2"><label class="form-label">Code</label><input name="code" class="sos-input" required maxlength="30" placeholder="e.g. TUITION"></div>
<div class="mb-2"><label class="form-label">Category</label><select name="category" class="sos-input" required>@foreach(\App\Models\FeeHead::CATEGORIES as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label">Description</label><input name="description" class="sos-input" maxlength="500"></div>
<x-sos-button type="submit" variant="primary">Add fee head</x-sos-button></form></x-sos-card>@endcan</div>
</div>
@endsection

@extends('layouts.app')
@section('title', $parent->fullName())
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Parents', 'url' => route('parents.index')], ['label' => $parent->fullName()]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $parent->fullName() }}</h1><p class="sos-page-subtitle">{{ $parent->phone }} {{ $parent->email ? '· '.$parent->email : '' }} · <x-sos-badge variant="{{ $parent->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($parent->status) }}</x-sos-badge></p></div>
@can('parents.edit')<a href="{{ route('parents.edit', $parent) }}" class="sos-btn sos-btn-secondary sos-btn-md">Edit</a>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-12 col-lg-6"><x-sos-card title="Contact & preferences">
    <dl class="row mb-0 small">
        <dt class="col-4 text-muted">Occupation</dt><dd class="col-8">{{ $parent->occupation ?? '—' }}</dd>
        <dt class="col-4 text-muted">Address</dt><dd class="col-8">{{ $parent->address ?? '—' }}{{ $parent->city ? ', '.$parent->city : '' }}{{ $parent->state ? ', '.$parent->state : '' }} {{ $parent->pincode ?? '' }}</dd>
        <dt class="col-4 text-muted">Preference</dt><dd class="col-8">{{ ucfirst($parent->communication_preference ?? 'all') }}</dd>
        <dt class="col-4 text-muted">SMS / Email / WhatsApp</dt><dd class="col-8">{{ $parent->sms_opt_in ? 'SMS ✓' : 'SMS ✗' }} · {{ $parent->email_opt_in ? 'Email ✓' : 'Email ✗' }} · {{ $parent->whatsapp_opt_in ? 'WhatsApp ✓' : 'WhatsApp ✗' }}</dd>
        <dt class="col-4 text-muted">Login account</dt><dd class="col-8">{{ $parent->user ? $parent->user->email.' (Parent/Guardian)' : 'No account yet' }}</dd>
    </dl>
</x-sos-card></div>
<div class="col-12 col-lg-6"><x-sos-card title="Linked children">
    @if($parent->students->isEmpty())
        <x-sos-empty-state icon="users" title="No children linked" description="Link a child from the edit page." />
    @else
    <x-sos-table :headers="['Child', 'Class', 'Relationship', '']">
        @foreach($parent->students as $student)
        <tr>
            <td><a href="{{ route('students.show', $student) }}">{{ $student->fullName() }}</a><br><span class="text-muted small">{{ $student->admission_no }}</span></td>
            <td>{{ $student->schoolClass?->name ?? '—' }} {{ $student->section?->name ? '· '.$student->section->name : '' }}</td>
            <td>{{ ucfirst($student->pivot->relationship) }}</td>
            <td class="text-end">@can('parents.edit')<form action="{{ route('parents.unlink-child', [$parent, $student]) }}" method="POST" class="d-inline" onsubmit="return confirm('Unlink this child?')">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Unlink</x-sos-button></form>@endcan</td>
        </tr>
        @endforeach
    </x-sos-table>
    @endif
    @can('parents.edit')
    <form action="{{ route('parents.link-child', $parent) }}" method="POST" class="row g-2 mt-3">@csrf
        <div class="col-6"><select name="student_id" class="sos-select" required><option value="">Link a child…</option>@foreach(\App\Models\Student::where('school_id', $parent->school_id)->orderBy('first_name')->get() as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_no }})</option>@endforeach</select></div>
        <div class="col-3"><select name="relationship" class="sos-select"><option value="father">Father</option><option value="mother">Mother</option><option value="guardian">Guardian</option><option value="parent">Parent</option><option value="other">Other</option></select></div>
        <div class="col-3"><x-sos-button type="submit" variant="primary" size="sm">Link child</x-sos-button></div>
    </form>
    @endcan
</x-sos-card></div>
</div>
@endsection

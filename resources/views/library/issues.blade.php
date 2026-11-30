@extends('layouts.app')
@section('title', 'Issue & Return')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Issue & Return</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Issue a book">
@can('library.create')<form method="POST" action="{{ route('library.issues.store') }}" class="row g-2">@csrf
<div class="col-md-5"><select name="book_id" class="sos-input" required><option value="">Book (available copies only)</option>@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->title }} ({{ $b->available_copies }} available)</option>@endforeach</select></div>
<div class="col-md-4"><select name="library_member_id" class="sos-input" required><option value="">Member</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->membership_no }} — {{ $m->student?->fullName() ?? $m->employee?->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><x-sos-button type="submit" variant="primary">Issue book</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Issues">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['issued','returned','overdue'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($issues->isEmpty())<x-sos-empty-state icon="book-open" title="No issues yet" description="Issue books above; overdue fines post to the student fee ledger on return." />@else
<x-sos-table :headers="['Book', 'Member', 'Issued', 'Due', 'Status', 'Fine', '']">
@foreach($issues as $i)<tr><td>{{ $i->book?->title ?? '—' }}</td><td>{{ $i->member?->membership_no ?? '—' }}</td><td>{{ $i->issue_date->format('d M Y') }}</td><td>{{ $i->due_date->format('d M Y') }}</td><td>{{ ucfirst($i->status) }}</td><td>{{ \App\Support\Money::format((int)$i->fine_paise) }}</td>
<td class="text-end">@can('library.edit')@if($i->status !== 'returned')<form method="POST" action="{{ route('library.issues.return', $i) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Return</button></form>
<form method="POST" action="{{ route('library.issues.renew', $i) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Renew</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$issues" /></div>@endif</x-sos-card>
@endsection

@extends('layouts.app')
@section('title', 'Reservations')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Reservations</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Reserve a book">
@can('library.create')<form method="POST" action="{{ route('library.reservations.store') }}" class="row g-2">@csrf
<div class="col-md-5"><select name="book_id" class="sos-input" required><option value="">Book</option>@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->title }}</option>@endforeach</select></div>
<div class="col-md-4"><select name="library_member_id" class="sos-input" required><option value="">Member</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->membership_no }} — {{ $m->student?->fullName() ?? $m->employee?->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><x-sos-button type="submit" variant="primary">Reserve (7 days)</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Reservations">
@if($reservations->isEmpty())<x-sos-empty-state icon="bookmark" title="No reservations" description="Reservations hold a book for 7 days." />@else
<x-sos-table :headers="['Book', 'Member', 'Reserved', 'Expires', 'Status', '']">
@foreach($reservations as $r)<tr><td>{{ $r->book?->title ?? '—' }}</td><td>{{ $r->member?->membership_no ?? '—' }}</td><td>{{ $r->reserved_at->format('d M Y') }}</td><td>{{ $r->expires_at?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td>
<td class="text-end">@can('library.edit')@if($r->status === 'pending')<form method="POST" action="{{ route('library.reservations.status', $r) }}" class="d-inline">@csrf<input type="hidden" name="status" value="fulfilled"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Fulfil</button></form>
<form method="POST" action="{{ route('library.reservations.status', $r) }}" class="d-inline">@csrf<input type="hidden" name="status" value="cancelled"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Cancel</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$reservations" /></div>@endif</x-sos-card>
@endsection

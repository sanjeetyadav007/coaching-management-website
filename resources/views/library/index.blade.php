@extends('layouts.app')
@section('title', 'Library Catalogue')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Library Catalogue</h1><p class="sos-page-subtitle">Book catalogue, members, issue/return, renewals and reservations.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">
<div class="col-md-4"><x-sos-stat-card label="Books issued now" :value="$issuedCount" /></div>
<div class="col-md-4"><x-sos-stat-card label="Overdue books" :value="$overdueCount" /></div></div>
<x-sos-card title="Add a book">
@can('library.create')<form method="POST" action="{{ route('library.books.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="title" class="sos-input" placeholder="Title" required></div>
<div class="col-md-2"><input name="author" class="sos-input" placeholder="Author"></div>
<div class="col-md-2"><input name="isbn" class="sos-input" placeholder="ISBN"></div>
<div class="col-md-2"><select name="book_category_id" class="sos-input"><option value="">Category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-1"><input name="total_copies" type="number" min="1" value="1" class="sos-input" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add book</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Add a category">
@can('library.create')<form method="POST" action="{{ route('library.categories.store') }}" class="row g-2">@csrf
<div class="col-md-4"><input name="name" class="sos-input" placeholder="Category name" required></div>
<div class="col-md-3"><input name="code" class="sos-input" placeholder="Code" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Add category</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Catalogue">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><input name="search" class="sos-input" placeholder="Search title, author or ISBN" value="{{ request('search') }}"></div>
<div class="col-md-3"><select name="book_category_id" class="sos-input"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" {{ request('book_category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Search</x-sos-button></div></form>
@if($books->isEmpty())<x-sos-empty-state icon="library" title="No books yet" description="Add books with ISBN, author, publisher and copies." />@else
<x-sos-table :headers="['Title', 'Author', 'ISBN', 'Category', 'Available', 'Total', '']">
@foreach($books as $b)<tr><td>{{ $b->title }}</td><td>{{ $b->author ?? '—' }}</td><td>{{ $b->isbn ?? '—' }}</td><td>{{ $b->category?->name ?? '—' }}</td><td>{{ $b->available_copies }}</td><td>{{ $b->total_copies }}</td>
<td class="text-end"><a href="{{ route('library.books.show', $b) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$books" /></div>@endif</x-sos-card>
@endsection

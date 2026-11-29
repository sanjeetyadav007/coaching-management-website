@extends('layouts.app')

@section('title', 'Notifications')

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Notifications']]" />
@endsection

@section('content')
@php
    $notifications = $notifications ?? collect();
@endphp

<div class="sos-page-header">
    <div>
        <h1 class="sos-page-title">Notifications</h1>
        <p class="sos-page-subtitle">Announcements and alerts sent to you.</p>
    </div>
    @if($notifications->whereNull('read_at')->count() > 0)
        <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
            @csrf
            <x-sos-button type="submit" variant="secondary" icon="check-check">Mark all as read</x-sos-button>
        </form>
    @endif
</div>

<x-sos-card>
    @if($notifications->count())
        <ul class="list-unstyled mb-0">
            @foreach($notifications as $notification)
                <li class="d-flex gap-3 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="sos-stat-icon" style="background: {{ empty($notification->read_at) ? 'var(--sos-accent-soft)' : 'var(--sos-surface-muted)' }}; color: {{ empty($notification->read_at) ? 'var(--sos-accent)' : 'var(--sos-text-muted)' }}">
                        <i data-lucide="bell"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-semibold">{{ $notification->title }}</span>
                            @if(empty($notification->read_at))
                                <x-sos-badge variant="primary">Unread</x-sos-badge>
                            @endif
                        </div>
                        @if(!empty($notification->body))
                            <p class="text-muted small mb-1">{{ $notification->body }}</p>
                        @endif
                        <span class="text-muted small">{{ optional($notification->created_at)->diffForHumans() ?? '' }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
        @if(method_exists($notifications, 'links'))
            <div class="mt-3"><x-sos-pagination :paginator="$notifications" /></div>
        @endif
    @else
        <x-sos-empty-state icon="bell" title="No notifications yet"
            description="When the school sends you an announcement or alert, it will appear here." />
    @endif
</x-sos-card>
@endsection

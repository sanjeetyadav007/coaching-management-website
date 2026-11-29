@php
    $topNotifications = $topNotifications ?? collect();
    $unreadCount = $unreadNotificationsCount ?? $topNotifications->whereNull('read_at')->count();
    $user = auth()->user();
    $userInitials = $user ? collect(explode(' ', trim($user->name ?? '')))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') : 'SO';
@endphp
<header class="sos-topnav">
    <button type="button" class="sos-icon-btn" data-sidebar-toggle aria-label="Toggle sidebar">
        <i data-lucide="menu"></i>
    </button>

    <div class="sos-search">
        <i data-lucide="search" class="sos-search-icon"></i>
        <input type="search" class="sos-search-input" data-global-search placeholder="Search students, classes, employees…" aria-label="Global search" autocomplete="off">
        <div class="sos-search-results d-none" data-search-results role="listbox" aria-label="Search results"></div>
    </div>

    <div class="ms-auto d-flex align-items-center gap-1">
        <button type="button" class="sos-icon-btn" data-theme-toggle aria-label="Switch theme">
            <i data-lucide="sun" class="theme-icon-sun"></i>
            <i data-lucide="moon" class="theme-icon-moon d-none"></i>
        </button>

        <div class="dropdown">
            <button type="button" class="sos-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                <i data-lucide="bell"></i>
                @if($unreadCount > 0)
                    <span class="sos-dot" aria-label="{{ $unreadCount }} unread notifications"></span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end sos-dropdown-menu sos-notif-panel p-2">
                <div class="d-flex align-items-center justify-content-between px-2 pt-1 pb-2">
                    <strong class="fs-6">Notifications</strong>
                    <a href="{{ route('notifications.index') }}" class="small">View all</a>
                </div>
                @forelse($topNotifications->take(5) as $notification)
                    <a href="{{ route('notifications.index') }}" class="sos-notif-item {{ empty($notification->read_at) ? 'unread' : '' }}">
                        <i data-lucide="bell-ring" class="flex-shrink-0 mt-1"></i>
                        <span>
                            <span class="sos-notif-title d-block">{{ $notification->title }}</span>
                            <span class="d-block text-muted">{{ \Illuminate\Support\Str::limit($notification->body ?? '', 80) }}</span>
                            <span class="sos-notif-time">{{ optional($notification->created_at)->diffForHumans() }}</span>
                        </span>
                    </a>
                @empty
                    <p class="sos-search-empty mb-0">No notifications yet.</p>
                @endforelse
                @if($unreadCount > 0)
                    <form action="{{ route('notifications.read-all') }}" method="POST" class="mt-2">
                        @csrf
                        <button type="submit" class="sos-btn sos-btn-secondary sos-btn-sm w-100 justify-content-center">Mark all as read</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="dropdown">
            <button type="button" class="sos-topnav-user" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="sos-avatar">{{ strtoupper($userInitials) }}</span>
                <span class="sos-user-meta text-start">
                    <span class="d-block fw-semibold small lh-1">{{ $user->name ?? 'Signed in user' }}</span>
                    <span class="d-block text-muted small lh-1 mt-1">{{ $user->email ?? '' }}</span>
                </span>
                <i data-lucide="chevron-down" style="width:1rem;height:1rem;color:var(--sos-text-muted)"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end sos-dropdown-menu">
                <a class="dropdown-item" href="{{ route('profile') }}"><i data-lucide="user"></i> My profile</a>
                <a class="dropdown-item" href="{{ route('settings.index') }}"><i data-lucide="settings"></i> Settings</a>
                <a class="dropdown-item" href="{{ route('design-system') }}"><i data-lucide="palette"></i> Design system</a>
                <div class="dropdown-divider"></div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="dropdown-item w-100 text-start"><i data-lucide="log-out"></i> Sign out</button>
                </form>
            </div>
        </div>
    </div>
</header>

@php
    use App\Services\MenuService;
    $menuItems = MenuService::items();
    $currentSection = null;
@endphp
<aside class="sos-sidebar" aria-label="Main navigation">
    <a class="sos-sidebar-brand" href="{{ MenuService::url(['route' => 'dashboard']) }}">
        <span class="sos-brand-mark"><i data-lucide="graduation-cap"></i></span>
        <span class="sos-brand-text">SCHOOL OS</span>
    </a>

    <nav class="sos-sidebar-nav">
        @foreach($menuItems as $index => $item)
            @if(($item['section'] ?? null) !== $currentSection)
                @php
                    $currentSection = $item['section'] ?? null;
                @endphp
                @if($currentSection)
                    <div class="sos-nav-section">{{ $currentSection }}</div>
                @endif
            @endif

            @php
                $isActive = MenuService::isActive($item);
                $hasChildren = !empty($item['children']);
                $collapseId = 'sos-nav-' . $index;
            @endphp

            @if($hasChildren)
                <button type="button" class="sos-nav-item {{ $isActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        data-bs-target="#{{ $collapseId }}" aria-expanded="{{ $isActive ? 'true' : 'false' }}"
                        aria-controls="{{ $collapseId }}">
                    <i data-lucide="{{ $item['icon'] ?? 'circle' }}"></i>
                    <span class="sos-nav-label">{{ $item['label'] }}</span>
                    @if(!empty($item['phase']))
                        <span class="sos-nav-badge">P{{ $item['phase'] }}</span>
                    @endif
                    <i data-lucide="chevron-down" class="sos-nav-chevron"></i>
                </button>
                <div class="collapse {{ $isActive ? 'show' : '' }}" id="{{ $collapseId }}">
                    <div class="sos-nav-submenu">
                        @foreach($item['children'] as $child)
                            <a href="{{ MenuService::url($child) }}" class="sos-nav-item {{ MenuService::isActive($child) ? 'active' : '' }}">
                                <span class="sos-nav-label">{{ $child['label'] }}</span>
                                @if(!empty($child['phase']))
                                    <span class="sos-nav-badge">P{{ $child['phase'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ MenuService::url($item) }}" class="sos-nav-item {{ $isActive ? 'active' : '' }}">
                    <i data-lucide="{{ $item['icon'] ?? 'circle' }}"></i>
                    <span class="sos-nav-label">{{ $item['label'] }}</span>
                    @if(!empty($item['phase']))
                        <span class="sos-nav-badge">P{{ $item['phase'] }}</span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    <div class="sos-sidebar-footer">
        {{ $schoolName ?? config('app.name', 'SCHOOL OS') }}<br>
        Session {{ $sessionName ?? ($session->name ?? now()->format('Y') . '–' . (now()->format('Y') + 1)) }}
    </div>
</aside>

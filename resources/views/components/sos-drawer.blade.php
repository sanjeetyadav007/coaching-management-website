@props(['id' => 'sos-drawer', 'title' => null])
<div class="sos-drawer" id="{{ $id }}" role="dialog" aria-label="{{ $title }}" {{ $attributes }}>
    <div class="sos-drawer-header">
        @if($title)<h5 class="mb-0">{{ $title }}</h5>@endif
        <button type="button" class="sos-btn sos-btn-ghost sos-btn-sm" data-drawer-close aria-label="Close drawer">
            <i data-lucide="x"></i>
        </button>
    </div>
    <div class="sos-drawer-body">{{ $slot }}</div>
    @isset($footer)
        <div class="sos-card-footer">{{ $footer }}</div>
    @endisset
</div>

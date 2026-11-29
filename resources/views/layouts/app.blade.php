<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ session('theme', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SCHOOL OS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('css/components.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <script>
        // Apply persisted theme before paint to avoid a flash.
        try { var t = localStorage.getItem('sos-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    @stack('styles')
</head>
<body>
<div class="sos-layout">
    @include('layouts.partials.sidebar')
    <div class="sos-sidebar-backdrop" aria-hidden="true"></div>

    <div class="sos-main">
        @include('layouts.partials.topnav')

        <main class="sos-content">
            @if(isset($breadcrumbs) || View::hasSection('breadcrumbs'))
                <nav class="mb-3" aria-label="breadcrumb">
                    @yield('breadcrumbs')
                </nav>
            @endif

            @yield('content')
        </main>

        <footer class="sos-footer">
            <span>SCHOOL OS — Premium Enterprise School Management Platform</span>
            <span>Version {{ config('schoolos.version', '1.0.0-phase1') }} &middot; {{ now()->year }}</span>
        </footer>
    </div>
</div>

@include('layouts.partials.toasts')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>

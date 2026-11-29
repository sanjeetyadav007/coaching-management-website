<div class="sos-toast-stack" aria-live="polite">
    @if(session('success'))
        <div class="sos-toast sos-toast-success" data-toast role="status">
            <i data-lucide="check-circle-2"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="sos-toast sos-toast-error" data-toast role="alert">
            <i data-lucide="alert-circle"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if(session('warning'))
        <div class="sos-toast sos-toast-warning" data-toast role="status">
            <i data-lucide="alert-triangle"></i>
            <span>{{ session('warning') }}</span>
            <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if(session('info'))
        <div class="sos-toast sos-toast-info" data-toast role="status">
            <i data-lucide="info"></i>
            <span>{{ session('info') }}</span>
            <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
        </div>
    @endif
    @if($errors->any())
        <div class="sos-toast sos-toast-error" data-toast role="alert">
            <i data-lucide="alert-circle"></i>
            <span>Please check the form — {{ $errors->count() }} {{ \Illuminate\Support\Str::plural('field', $errors->count()) }} need attention.</span>
            <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
        </div>
    @endif
</div>

@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<div class="sos-login-card">
    <div class="sos-login-brand">
        <span class="sos-brand-mark"><i data-lucide="graduation-cap"></i></span>
        <span class="fs-4 fw-bold">SCHOOL OS</span>
    </div>

    <x-sos-card title="Sign in to your school" subtitle="Use the account provided by your school administrator.">
        <form action="{{ route('login.attempt') }}" method="POST">
            @csrf

            <x-sos-input label="Email address" name="email" type="email" required />

            <x-sos-input label="Password" name="password" type="password" required />

            <div class="d-flex align-items-center justify-content-between mb-3">
                <label class="form-check-label d-flex align-items-center gap-2 mb-0">
                    <input type="checkbox" name="remember" value="1" class="form-check-input m-0" @checked(old('remember'))> Remember me
                </label>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </div>

            <x-sos-button type="submit" variant="primary" class="w-100 justify-content-center" icon="log-in">Sign in</x-sos-button>
        </form>

        <p class="text-center text-muted small mt-3 mb-0">
            Cannot sign in? Contact your administrator.
        </p>
    </x-sos-card>

    <p class="text-center text-muted small mt-3">Premium Enterprise School Management Platform</p>
</div>
@endsection

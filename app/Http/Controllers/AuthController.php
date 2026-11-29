<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use App\Services\QrService;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->recordLogin($request, null, false, 'locked out ('.$seconds.'s remaining)', false);

            return back()->withErrors(['email' => "Too many failed login attempts. Try again in {$seconds} seconds."])->onlyInput('email');
        }

        $user = User::where('email', $credentials['email'])->first();

        if ($user && ! $user->isActive()) {
            RateLimiter::hit($key, 900);
            $this->recordLogin($request, $user, false, 'account inactive', false);

            return back()->withErrors(['email' => 'This account is deactivated. Contact your administrator.'])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 900);
            $this->recordLogin($request, $user, false, 'invalid credentials', false);

            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user = Auth::user();

        if ($user->two_factor_enabled && $user->two_factor_secret) {
            // MFA challenge: hold the login in the session until TOTP verifies.
            Auth::logout();
            $request->session()->put('mfa_user_id', $user->id);
            $request->session()->put('mfa_remember', $request->boolean('remember'));
            $this->recordLogin($request, $user, true, null, true);

            return redirect()->route('mfa.challenge');
        }

        $this->completeLogin($request, $user);

        if ($user->must_change_password) {
            return redirect()->route('security.password')
                ->with('warning', 'This is a seeded account. Change your password before continuing.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showMfaChallenge()
    {
        if (! session()->has('mfa_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.mfa-challenge');
    }

    public function verifyMfaChallenge(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = User::find(session('mfa_user_id'));
        if (! $user || ! $user->two_factor_secret) {
            return redirect()->route('login');
        }
        if (! TotpService::verify($user->two_factor_secret, $request->input('code'))) {
            $this->recordLogin($request, $user, false, 'invalid MFA code', true);

            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }

        $remember = (bool) session('mfa_remember', false);
        $request->session()->forget(['mfa_user_id', 'mfa_remember']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->completeLogin($request, $user);

        if ($user->must_change_password) {
            return redirect()->route('security.password')
                ->with('warning', 'This is a seeded account. Change your password before continuing.');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function completeLogin(Request $request, User $user): void
    {
        $user->update(['last_login_at' => now()]);
        $this->recordLogin($request, $user, true, null, false);
        AuditLog::create([
            'user_id' => $user->id, 'action' => 'login', 'module' => 'auth',
            'record_type' => 'user', 'record_id' => $user->id,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);
    }

    private function recordLogin(Request $request, ?User $user, bool $successful, ?string $reason, bool $mfaRequired): void
    {
        LoginHistory::create([
            'user_id' => $user?->id,
            'email' => $user?->email ?? $request->input('email', ''),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'successful' => $successful,
            'failure_reason' => $reason,
            'mfa_required' => $mfaRequired,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // --- Forgot / reset password (Laravel broker; mail driver is `log` locally) ---
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'If an account exists for that email, a reset link has been sent. (Local mail driver is `log` — the link is written to storage/logs/laravel.log.)')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been reset. Sign in with the new password.')
            : back()->withErrors(['email' => __($status)])->onlyInput('email');
    }

    // --- Secure password change ---
    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()],
        ]);
        $request->user()->forceFill(['password' => Hash::make($request->input('password')), 'must_change_password' => false])->save();

        return redirect()->route('security.password')->with('success', 'Password changed successfully.');
    }

    // --- Session management (database session driver) ---
    public function sessions(Request $request)
    {
        $user = $request->user();
        $sessions = DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get();
        $currentId = $request->session()->getId();

        return view('auth.sessions', ['sessions' => $sessions, 'currentId' => $currentId]);
    }

    public function revokeSession(Request $request, string $id)
    {
        $user = $request->user();
        $session = DB::table('sessions')->where('id', $id)->where('user_id', $user->id)->first();
        abort_if(! $session, 404);
        DB::table('sessions')->where('id', $id)->delete();

        if ($id === $request->session()->getId()) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('status', 'Your current session was revoked. Sign in again.');
        }

        return redirect()->route('security.sessions')->with('success', 'Session revoked.');
    }

    public function revokeOtherSessions(Request $request)
    {
        DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())->delete();

        return redirect()->route('security.sessions')->with('success', 'All other sessions revoked.');
    }

    // --- Login history ---
    public function loginHistory(Request $request)
    {
        $histories = $request->user()->loginHistories()->paginate(20);

        return view('auth.login-history', ['histories' => $histories]);
    }

    // --- MFA (TOTP) setup ---
    public function showMfa(Request $request)
    {
        $user = $request->user();

        return view('auth.mfa', ['user' => $user]);
    }

    public function setupMfa(Request $request)
    {
        $user = $request->user();
        $secret = TotpService::generateSecret();
        $request->session()->put('mfa_setup_secret', $secret);

        return view('auth.mfa-setup', [
            'secret' => $secret,
            'qrDataUri' => QrService::svgDataUri(TotpService::provisioningUri($secret, $user->email)),
        ]);
    }

    public function confirmMfa(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);
        $secret = $request->session()->get('mfa_setup_secret');
        if (! $secret || ! TotpService::verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'The verification code is incorrect. Try again.']);
        }
        $request->user()->update([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ]);
        $request->session()->forget('mfa_setup_secret');

        return redirect()->route('security.mfa')->with('success', 'Two-factor authentication is now enabled.');
    }

    public function disableMfa(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->user()->update([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
        ]);

        return redirect()->route('security.mfa')->with('success', 'Two-factor authentication disabled.');
    }
}

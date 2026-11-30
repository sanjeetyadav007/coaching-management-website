<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\MfaRecoveryCode;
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
        // Accepts either the 6-digit TOTP code or a one-time recovery code
        // (10 characters, shown as XXXXX-XXXXX). A recovery code is
        // single-use: it is marked used the moment it authenticates.
        $request->validate(['code' => ['required', 'string', 'min:6', 'max:13']]);
        $user = User::find(session('mfa_user_id'));
        if (! $user || ! $user->two_factor_secret) {
            return redirect()->route('login');
        }
        $code = $request->input('code');
        // A 6-character code is a TOTP code; anything else is tried as a
        // recovery code (so a recovery code that happens to contain 6
        // digits is never mistaken for a TOTP code).
        $totpOk = strlen($code) === 6 && TotpService::verify($user->two_factor_secret, $code);
        $recoveryOk = false;
        if (! $totpOk) {
            $recoveryOk = $this->consumeRecoveryCode($user, $code);
        }
        if (! $totpOk && ! $recoveryOk) {
            $this->recordLogin($request, $user, false, 'invalid MFA code', true);

            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }
        if ($recoveryOk) {
            AuditLog::create([
                'user_id' => $user->id, 'action' => 'mfa.recovery_code_used', 'module' => 'auth',
                'record_type' => 'user', 'record_id' => $user->id,
                'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
            ]);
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

        return view('auth.mfa', [
            'user' => $user,
            'recoveryCodesRemaining' => MfaRecoveryCode::where('user_id', $user->id)->whereNull('used_at')->count(),
        ]);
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
        $user = $request->user();
        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ]);
        $request->session()->forget('mfa_setup_secret');

        // Phase 7: one-time recovery codes, shown exactly once. Only the
        // bcrypt hashes are stored; the plaintext codes live in the
        // session flash for the single redirect that displays them.
        $codes = $this->generateRecoveryCodes($user);
        $request->session()->flash('mfa_recovery_codes', $codes);

        return redirect()->route('security.mfa.recovery-codes');
    }

    /**
     * One-time display of freshly generated recovery codes. The plaintext
     * codes exist only in the session flash from generation/regeneration;
     * refreshing or revisiting this page shows nothing (codes are not
     * recoverable afterwards — regenerate to get a new set).
     */
    public function showRecoveryCodes(Request $request)
    {
        $codes = $request->session()->get('mfa_recovery_codes');
        if (! is_array($codes) || $codes === []) {
            return redirect()->route('security.mfa');
        }

        return view('auth.mfa-recovery-codes', ['codes' => $codes]);
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_if(! $user->two_factor_enabled, 403, 'Two-factor authentication is not enabled.');
        $codes = $this->generateRecoveryCodes($user);
        AuditLog::create([
            'user_id' => $user->id, 'action' => 'mfa.recovery_codes_regenerated', 'module' => 'auth',
            'record_type' => 'user', 'record_id' => $user->id,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);
        $request->session()->flash('mfa_recovery_codes', $codes);

        return redirect()->route('security.mfa.recovery-codes');
    }

    /**
     * Generate 8 fresh recovery codes for a user, deleting all previous
     * ones (used and unused). Returns the plaintext codes — the caller
     * must show them once and never persist them.
     */
    private function generateRecoveryCodes(User $user): array
    {
        MfaRecoveryCode::where('user_id', $user->id)->delete();
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $raw = strtoupper(Str::random(10));
            // Drop ambiguous characters so a printed code is unambiguous.
            $raw = strtr($raw, ['0' => '2', 'O' => 'X', '1' => '3', 'I' => 'Y', 'L' => 'Z']);
            $code = substr($raw, 0, 5).'-'.substr($raw, 5, 5);
            MfaRecoveryCode::create(['user_id' => $user->id, 'code_hash' => Hash::make($code)]);
            $codes[] = $code;
        }

        return $codes;
    }

    /** Normalise and consume one unused recovery code. True on success. */
    private function consumeRecoveryCode(User $user, string $input): bool
    {
        $normalised = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
        if (strlen($normalised) !== 10) {
            return false;
        }
        $candidate = substr($normalised, 0, 5).'-'.substr($normalised, 5, 5);
        foreach (MfaRecoveryCode::where('user_id', $user->id)->whereNull('used_at')->get() as $row) {
            if (Hash::check($candidate, $row->code_hash)) {
                $row->update(['used_at' => now()]);

                return true;
            }
        }

        return false;
    }

    public function disableMfa(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->user()->update([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
        ]);
        MfaRecoveryCode::where('user_id', $request->user()->id)->delete();

        return redirect()->route('security.mfa')->with('success', 'Two-factor authentication disabled.');
    }
}

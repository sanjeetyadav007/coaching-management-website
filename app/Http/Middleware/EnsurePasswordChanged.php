<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Seeded accounts must change their password before using the app. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ($user->must_change_password ?? false)) {
            $allowed = $request->routeIs('security.password', 'security.password.update', 'logout', 'login', 'mfa.challenge*');
            if (! $allowed) {
                return redirect()->route('security.password')
                    ->with('warning', 'You must change your password before continuing.');
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $guard = Auth::guard();

        if (!$user || !$user->is_active) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Votre session a expiré. Veuillez vous reconnecter.',
            ]);
        }

        $sessionVersion = $request->session()->get('auth.session_version');

        if (!is_string($sessionVersion) && $guard->viaRemember()) {
            $sessionVersion = (string) $user->getRememberToken();
            $request->session()->put('auth.session_version', $sessionVersion);
        }

        if (
            !is_string($sessionVersion)
            || !hash_equals((string) $user->getRememberToken(), $sessionVersion)
        ) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Votre session a expiré. Veuillez vous reconnecter.',
            ]);
        }

        return $next($request);
    }
}

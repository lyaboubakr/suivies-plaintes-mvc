<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email|max:190',
            'password' => 'required|max:255',
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Trop de tentatives. Réessayez dans 15 minutes.',
            ]);
        }

        $credentials = [
            'email'     => trim($request->input('email')),
            'password'  => $request->input('password'),
            'is_active' => 1,
        ];

        $remember = $request->boolean('remember_me');

        Auth::guard()->setRememberDuration(30 * 24 * 60);

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $request->session()->put('auth.session_version', (string) Auth::user()->getRememberToken());
            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 900);

        return back()->withErrors([
            'email' => 'Adresse e-mail ou mot de passe incorrect.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}

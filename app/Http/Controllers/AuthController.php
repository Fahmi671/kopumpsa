<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Failed attempts allowed before the login is blocked. */
    private const MAX_ATTEMPTS = 5;

    /** Seconds the login stays blocked. */
    private const LOCKOUT_SECONDS = 60;

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $key = $this->throttleKey($request);

        // Intrusion Detection and Limit Access: a blocked account is refused even with the correct password.
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->blocked($key);
        }

        // Authenticate Users: the password is compared with the stored hash.
        // "Remember me" is not used, so the session timeout always applies.
        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                return $this->blocked($key);
            }

            return back()->withErrors([
                'username' => 'Incorrect username or password. Please try again.',
            ])->onlyInput('username');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('username')->toString()).'|'.$request->ip());
    }

    private function blocked(string $key)
    {
        $seconds = RateLimiter::availableIn($key);

        $view = view('auth.login')->withErrors([
            'username' => 'Too many failed attempts. Please try again in '.$seconds.' seconds.',
        ]);

        return response($view, 429)->header('Retry-After', $seconds);
    }
}

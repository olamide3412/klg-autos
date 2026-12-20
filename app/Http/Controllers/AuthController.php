<?php

namespace App\Http\Controllers;

use App\Enums\StatusEnums;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLinkRequestForm()
    {
        return Inertia::render('Auth/Login')->withViewData([
            'meta' => [
                'title' => 'Staff Sign In | KLG Autos',
                'robots' => 'noindex, nofollow',
            ],
        ]);
    }

    public function login(Request $request)
    {
        $rules = [
            'login' => ['required', 'string'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ];

        if (filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'))) {
            $rules['cf_turnstile_response'] = ['required', 'string', new Turnstile()];
        }

        $credentials = $request->validate($rules, [
            'cf_turnstile_response.required' => 'Please complete the CAPTCHA verification.',
        ]);

        $remember = $request->boolean('remember');
        $loginInput = trim($credentials['login']);
        $key = 'staff-login:' . Str::lower($loginInput) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'login' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }

        // Determine primary field from input format, then fall back once to the other field
        $field = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $otherField = $field === 'email' ? 'username' : 'email';

        if (Auth::attempt([$field => $loginInput, 'password' => $credentials['password']], $remember) ||
            Auth::attempt([$otherField => $loginInput, 'password' => $credentials['password']], $remember)) {
            $user = Auth::user();

            if ($user && $user->status && $user->status !== StatusEnums::Enable->value) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'login' => 'Your account has been disabled.',
                ]);
            }

            RateLimiter::clear($key);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard')->with('message', 'Login successful!');
        }

        RateLimiter::hit($key, 900);

        return back()->withErrors([
            'login' => 'The provided credentials do not match our records.',
        ])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

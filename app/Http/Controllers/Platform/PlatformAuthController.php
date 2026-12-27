<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlatformAuthController extends Controller
{
    public function create()
    {
        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Please try again in '
                    . RateLimiter::availableIn($throttleKey) . ' seconds.',
            ]);
        }

        $authenticated = Auth::guard('platform')->attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'is_active' => true,
        ]);

        if (!$authenticated) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'The email address or password is incorrect, or this admin account is inactive.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        Auth::guard('platform')->user()->forceFill([
            'last_login_at' => now(),
        ])->save();

        return redirect()->intended(route('platform.dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::guard('platform')->logout();

        // Do not invalidate the whole session: the POS web guard is separate.
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }
}

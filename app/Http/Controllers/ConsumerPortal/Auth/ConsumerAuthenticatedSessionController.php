<?php

namespace App\Http\Controllers\ConsumerPortal\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class ConsumerAuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('consumer.auth.login');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        $remember = (bool) $request->boolean('remember');

        // Attempt authentication; if the DB connection is unavailable, fail gracefully.
        try {
            $ok = Auth::guard('consumer')->attempt([
                'username' => $validated['username'],
                'password' => $validated['password'],
            ], $remember);
        } catch (\Throwable $e) {
            // Avoid 500 errors when the DB (mysql) is down. Report and show a friendly message.
            try { report($e); } catch (\Throwable $ignore) {}
            return back()->withErrors([
                'username' => 'Login service is temporarily unavailable. Please try again later.',
            ])->onlyInput('username');
        }

        if (! $ok) {
            RateLimiter::hit($this->throttleKey($request));
            return back()->withErrors([
                'username' => 'These credentials do not match our records.',
            ])->onlyInput('username');
        }

        RateLimiter::clear($this->throttleKey($request));

        $request->session()->regenerate();

        $user = Auth::guard('consumer')->user();
        if (! $user || $user->getAttribute('role') !== 'consumer') {
            Auth::guard('consumer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'username' => 'Only consumer accounts can log in here.',
            ])->onlyInput('username');
        }

        // Show success message then redirect to Consumer dashboard
        return view('auth.prompt', [
            'title'      => 'Logging in...',
            'success'    => 'Login successful! Redirecting to your dashboard...',
            'redirectTo' => route('consumer.dashboard'),
            'preDelay'   => 800,
            'postDelay'  => 1200,
        ]);
    }

    public function destroy(Request $request)
    {
        Auth::guard('consumer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('consumer.login');
    }

    private function throttleKey(Request $request): string
    {
        $username = (string) $request->input('username', '');
        return Str::transliterate(Str::lower($username).'|'.$request->ip());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'username' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }
}

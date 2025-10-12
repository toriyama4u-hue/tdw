<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Username optional; will be generated if missing
            'username' => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // Role optional; model boot will default to 'staff'
            'role' => ['sometimes', 'string', 'in:admin,staff,meter_reader'],
        ]);

        $username = $validated['username'] ?? null;
        if (empty($username)) {
            $base = Str::of($validated['name'] ?? 'user')->lower()->slug('_')->limit(30, '');
            $username = (string) $base.'_'.Str::lower(Str::random(6));
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? null, // model boot will enforce default
        ]);

        event(new Registered($user));

        // Immediately authenticate and redirect to the dashboard
        Auth::guard('web')->login($user);
        Auth::shouldUse('web');
        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}

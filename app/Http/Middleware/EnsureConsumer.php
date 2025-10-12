<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class EnsureConsumer
{
    public function handle(Request $request, Closure $next)
    {
        /** @var User|null $user */
        $user = Auth::guard('consumer')->user();

        // If unauthenticated, send to consumer login (no admin cross-link)
        if (! $user) {
            return redirect()->route('consumer.login');
        }

        // If authenticated but not a consumer, sign out and send to consumer login
        if ($user->role !== 'consumer') {
            Auth::guard('consumer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('consumer.login')
                ->with('status', 'Please sign in with a Consumer account to access the Consumer Portal.');
        }

        return $next($request);
    }
}
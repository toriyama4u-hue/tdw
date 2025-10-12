<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Providers\AppServiceProvider;

class EnforceDomainAccess
{
    public function handle(Request $request, Closure $next)
    {
        // Allow API routes to bypass domain restrictions
        if ($request->is('api/*')) {
            return $next($request);
        }

        // Prevent consumer portal from accessing admin routes
        if (AppServiceProvider::isConsumerPortal() && $request->is('admin/*')) {
            abort(404);
        }

        return $next($request);
    }
}

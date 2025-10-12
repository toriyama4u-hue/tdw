<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class DomainRouting
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $consumerDomain = config('app.consumer_domain', 'consumer.localhost');

        // Set portal type early in request lifecycle
        Config::set('app.is_consumer_portal', $host === $consumerDomain);
        Config::set('app.current_portal', $host === $consumerDomain ? 'consumer' : 'admin');

        // Share with views
        view()->share('isConsumerPortal', $host === $consumerDomain);

        return $next($request);
    }
}

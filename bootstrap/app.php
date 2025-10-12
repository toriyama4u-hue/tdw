 <?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route middleware aliases
        $middleware->alias([
            'consumer' => \App\Http\Middleware\EnsureConsumer::class,
        ]);

        // Global input sanitization for all web requests
        // - Trims & normalizes whitespace
        // - Strips HTML tags (defense-in-depth; Blade escapes output by default)
        // - Skips passwords & file uploads
        $middleware->append(\App\Http\Middleware\SanitizeInput::class);

        // Domain-based routing detection (must run early to set portal context)
        $middleware->append(\App\Http\Middleware\DomainRouting::class);

        // Enforce domain access restrictions (prevent cross-portal access)
        $middleware->append(\App\Http\Middleware\EnforceDomainAccess::class);
    })
    // Register app service bindings (repositories/services) so Barangay actions work
    ->withProviders([
        \App\Providers\RepositoryServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        // Gracefully handle CSRF token mismatch on consumer auth to avoid 419 "Page Expired"
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->routeIs('consumer.logout')) {
                // Treat this as a normal sign-out; redirect cleanly to Consumer login
                return redirect()->route('consumer.login')->with('info', 'You have been signed out.');
            }
            if ($request->routeIs('consumer.login.store')) {
                // Login form posted with stale/invalid CSRF (BFCache, long idle). Redirect to login cleanly.
                return redirect()->route('consumer.login')->with('status', 'Session expired. Please sign in again.');
            }
            if ($request->routeIs('consumer.register.store')) {
                // Registration form posted with stale token. Redirect back to registration gracefully.
                return redirect()->route('consumer.register')->with('status', 'Session expired. Please submit the form again.');
            }
            return null; // fall back to the default handler for all other cases
        });
    })->create();

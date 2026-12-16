<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/auth.php',
            __DIR__.'/../routes/app.php',
            __DIR__.'/../routes/admin.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../routes/console-backup.php',
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'approved' => \App\Http\Middleware\EnsureApproved::class,
            'maintenance' => \App\Http\Middleware\ForceMaintenance::class,
        ]);

        // When the owner switches the site to "maintenance" from
        // Admin → System Status, visitors get a friendly holding page.
        //
        // This sits at the front of the *web* group rather than the global
        // stack, because it has to know who the visitor is. The session is
        // started by StartSession, which runs just before it — the admin
        // check would always fail otherwise and every administrator would be
        // locked out of the screen that turns maintenance mode off.
        $middleware->web(append: [
            \App\Http\Middleware\ForceMaintenance::class,
        ]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');

        // Add the baseline security response headers (Referrer-Policy, HSTS,
        // CSP, X-Frame-Options, X-Content-Type-Options). Appended to the global
        // stack so they also cover responses that never enter the web group,
        // such as the health check and any JSON endpoints.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Trust the local reverse-proxy/tunnel so the request scheme and host are
        // read from the X-Forwarded-* headers. Without this, a request that
        // arrives over HTTPS is treated as plain HTTP and every generated URL
        // (routes, redirects, canonical links) is emitted as http://, which
        // browsers treat as mixed content and flag as insecure.
        $middleware->trustProxies(at: '127.0.0.1,::1');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

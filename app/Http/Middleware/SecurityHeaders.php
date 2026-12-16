<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the baseline security response headers that the application is missing.
 *
 * Every header is opt-out through config/security.php so a deployment can relax
 * an individual rule without editing code. The defaults are chosen for a
 * Laravel application that embeds YouTube iframes:
 *
 *  - Referrer-Policy uses "strict-origin-when-cross-origin" rather than a
 *    stricter value on purpose. A stricter policy ("no-referrer" or "same-origin")
 *    withholds the referring origin from the YouTube embed, which makes the
 *    player reject the request with error 153.
 *  - Strict-Transport-Security is only sent over HTTPS. Sending it over plain
 *    HTTP is ignored by browsers, and pinning a development host to HTTPS is
 *    not useful.
 *  - Content-Security-Policy allows the YouTube frame and the media hosts the
 *    player needs, but keeps inline script and style out of the policy.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = config('security.headers', []);

        // The production policy blocks inline scripts, which the framework's
        // debug error page needs, so it is relaxed while APP_DEBUG is on.
        if (config('app.debug') && config('security.relax_in_debug', true)) {
            unset($headers['Content-Security-Policy']);
        }

        foreach ($headers as $name => $value) {
            // A null value disables an individual header.
            if ($value === null || $value === '') {
                continue;
            }

            // HSTS is only meaningful on a secure connection.
            if (strtolower($name) === 'strict-transport-security' && ! $request->isSecure()) {
                continue;
            }

            $response->headers->set($name, $value, true);
        }

        // Do not advertise the exact PHP version.
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}

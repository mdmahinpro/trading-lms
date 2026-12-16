<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a friendly holding page while the site is closed for changes.
 *
 * The switch is the `site.maintenance` setting, which the site owner can
 * toggle from Admin → System Status without touching any files.
 *
 * Administrators are let through, always. Otherwise turning maintenance on by
 * mistake would lock every admin out and need a developer to undo it.
 */
class ForceMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->maintenanceIsOn()) {
            return $next($request);
        }

        // An admin, or anyone who can reach the admin area, keeps working.
        if ($this->isAdmin($request)) {
            return $next($request);
        }

        // The health check must still answer, otherwise a deploy would think
        // the site is broken and roll itself back.
        if ($request->is('up')) {
            return $next($request);
        }

        // Anything that expects data (JSON, the admin's own XHR) gets a
        // normal response rather than an HTML page it cannot parse.
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'The site is temporarily closed for maintenance.',
            ], 503);
        }

        return response()->view('maintenance', [
            'message' => (string) (Setting::get('site.maintenance_message') ?: ''),
        ], 503);
    }

    /**
     * Is the person making this request an administrator?
     *
     * The session has already been started by the time this runs, so the
     * auth guard knows who is asking.
     */
    private function isAdmin(Request $request): bool
    {
        $user = $request->user();

        if ($user) {
            return (bool) $user->is_admin;
        }

        // A request made with an "Accept: application/json" header still
        // needs the guard check, because the session may not have been
        // attached yet on a redirect.
        try {
            return (bool) optional(Auth::guard()->user())->is_admin;
        } catch (\Throwable) {
            return false;
        }
    }

    private function maintenanceIsOn(): bool
    {
        // Reading the setting needs the database. If the database is down the
        // site is already broken, so let the request through and fail loudly
        // elsewhere rather than showing a misleading maintenance page.
        try {
            return (bool) Setting::get('site.maintenance');
        } catch (\Throwable) {
            return false;
        }
    }
}

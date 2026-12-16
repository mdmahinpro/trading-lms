<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The application name is an admin-editable setting ("brand.name"), so
        // renaming the site from Admin -> Settings does not require a deploy.
        // APP_NAME in .env is only the bootstrap fallback for the very first
        // request, before the settings cache has been read.
        //
        // The lookup is deferred to the first request rather than run here:
        // boot() runs before the database schema exists during tests and during
        // `php artisan migrate`, so querying settings at this point would fail
        // with "no such table: settings".
        $this->app->booted(function (): void {
            config([
                'app.name' => Setting::get('brand.name') ?: config('app.name'),
            ]);
        });

        // Emit Vite assets as root-relative paths (e.g. /build/assets/app.css).
        // Relative URLs inherit the scheme of the page that requests them, so the
        // same markup works over http on localhost and https behind a proxy or
        // tunnel. Absolute URLs built from APP_URL leak the wrong scheme and get
        // blocked as mixed content.
        //
        // Resolve the concrete instance rather than going through the facade:
        // during boot() the Vite singleton may not be bound yet, and the facade
        // would then call the method statically on the class name.
        $this->app->make(Vite::class)->createAssetPathsUsing(
            fn (string $path, ?bool $secure = null): string => '/'.ltrim($path, '/')
        );

        // Counts for the admin sidebar badges. Computed once per request and
        // only for admin pages, so the menu can show what needs attention
        // without the admin opening each screen to check.
        View::composer('layouts.admin', function ($view) {
            if (! auth()->check() || ! auth()->user()->is_admin) {
                $view->with('adminCounts', []);

                return;
            }

            $view->with('adminCounts', [
                'pending_users' => User::where('status', User::PENDING)->count(),
                'pending_enrollments' => Enrollment::where('status', Enrollment::PENDING)->count(),
                'open_tickets' => Ticket::where('status', Ticket::OPEN)->count(),
                'new_messages' => ContactMessage::where('handled', false)->count(),
            ]);
        });
    }
}

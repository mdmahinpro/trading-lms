<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security Response Headers
    |--------------------------------------------------------------------------
    |
    | These headers are applied by the App\Http\Middleware\SecurityHeaders
    | middleware. Set a value to null to omit that header entirely.
    |
    | The policy reflects the origins this application actually uses:
    |   www.youtube-nocookie.com  the lesson player embed
    |   i.ytimg.com               YouTube thumbnail images
    |   fonts.gstatic.com         the self-hosted Poppins webfont
    |   challenges.cloudflare.com Cloudflare Turnstile on the public forms
    |
    */

    'headers' => [

        // Prevents other sites from learning which pages a visitor is on.
        // "strict-origin-when-cross-origin" is deliberate: a stricter value
        // ("no-referrer" or "same-origin") withholds the referring origin from
        // the YouTube embed, which makes the player reject the request with
        // error 153.
        'Referrer-Policy' => 'strict-origin-when-cross-origin',

        // Tells browsers to only ever reach the site over HTTPS.
        'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',

        // Blocks MIME sniffing, which can turn a user-uploaded file into
        // executable content in the browser.
        'X-Content-Type-Options' => 'nosniff',

        // Stops the page from being framed by another site (clickjacking).
        'X-Frame-Options' => 'SAMEORIGIN',

        // Restricts browser features the application never uses.
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=(), usb=()',

        // Legacy clickjacking control for older browsers.
        'X-XSS-Protection' => '0',

        // The policy below allows the origins the application genuinely needs.
        //
        // 'unsafe-eval' in script-src is required by Alpine.js. Alpine 3
        // compiles every expression binding with `new Function()`, so without
        // it each x-data / x-show / x-model in the application throws a CSP
        // error and the page stays inert. It is the price of using Alpine; the
        // rest of the policy stays tight, and inline script is still allowed
        // only because the Blade templates carry small inline bootstraps.
        //
        // 'unsafe-inline' in style-src is required because Tailwind utilities
        // and the Alpine bindings set inline styles at runtime.
        //
        // script-src has to allow the YouTube iframe API. The lesson player
        // builds its own controls on top of the embed, so it needs the
        // JavaScript API rather than a bare iframe. Without this origin the
        // browser refuses to load the script, the player never initialises,
        // and every lesson shows "the video could not load".
        //
        // The player only reads the API from this origin and creates its
        // embed frames against it, so the origin is narrowed to the API
        // host rather than the whole of youtube.com.
        'Content-Security-Policy' => implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com https://www.youtube.com",
            "style-src 'self' 'unsafe-inline' https://fonts.gstatic.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https://i.ytimg.com https://*.ytimg.com",
            "frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com",
            "connect-src 'self' https://challenges.cloudflare.com",
            "media-src 'self' blob: https://www.youtube-nocookie.com",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "upgrade-insecure-requests",
        ]),

    ],

    /*
    |--------------------------------------------------------------------------
    | Headers that must not be set on a development machine
    |--------------------------------------------------------------------------
    |
    | When APP_DEBUG is on, the framework's error pages need inline styles and
    | scripts. Emitting the production policy over the development server
    | breaks the debug page, so the policy is relaxed in that case.
    |
    */

    'relax_in_debug' => true,

];

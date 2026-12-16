<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Locks in the baseline security response headers so a future change cannot
 * silently drop one of them.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_sends_the_baseline_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(), usb=()');
    }

    public function test_content_security_policy_allows_the_origins_the_app_uses(): void
    {
        $response = $this->get('/');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp, 'A Content-Security-Policy header should be sent.');

        // The lesson player embed and its thumbnails.
        $this->assertStringContainsString('https://www.youtube-nocookie.com', $csp);
        $this->assertStringContainsString('https://i.ytimg.com', $csp);

        // The self-hosted webfont and the Turnstile widget on the public forms.
        $this->assertStringContainsString('https://fonts.gstatic.com', $csp);
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);

        // Nothing should be able to frame the site or submit a form elsewhere.
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_referrer_policy_is_not_stricter_than_youtube_allows(): void
    {
        // A stricter referrer policy withholds the referring origin from the
        // YouTube embed, which makes the player fail with error 153.
        $referrer = $this->get('/')->headers->get('Referrer-Policy');

        $this->assertSame('strict-origin-when-cross-origin', $referrer);
        $this->assertNotSame('no-referrer', $referrer);
        $this->assertNotSame('same-origin', $referrer);
    }

    public function test_strict_transport_security_is_only_sent_over_https(): void
    {
        // Plain HTTP responses must not carry HSTS; browsers ignore it there
        // and a development host should never be pinned to HTTPS.
        //
        // The scheme is stated explicitly rather than left to APP_URL. The
        // test client builds the request URL from config('app.url'), so a
        // deployment whose APP_URL is an https:// address would otherwise
        // make this an HTTPS request and the assertion meaningless.
        $this->withServerVariables(['HTTPS' => 'off'])
            ->get('http://localhost/')
            ->assertHeaderMissing('Strict-Transport-Security');

        // A request that arrives over the trusted proxy as HTTPS must carry it.
        $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
            ->get('/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_security_headers_are_present_on_a_redirect(): void
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(302);
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}

<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);

        parent::tearDown();
    }

    public function test_baseline_headers_on_public_response(): void
    {
        $response = $this->get('/status');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_csp_starts_in_report_only_mode(): void
    {
        $response = $this->get('/status');

        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_csp_can_be_enforced(): void
    {
        config(['nexus.security.headers.csp_report_only' => false]);

        $response = $this->get('/status');

        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_absent_outside_production_https(): void
    {
        $this->get('/status')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/status')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_present_in_production_over_https(): void
    {
        config(['app.url' => 'https://localhost']);
        $this->app['env'] = 'production';

        $this->get('https://localhost/status')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_trusted_proxies_can_be_restricted_by_config(): void
    {
        config(['nexus.security.trusted_proxies' => '10.0.0.1, 10.0.0.2']);

        $request = Request::create('http://localhost/status', 'GET', server: [
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        (new TrustProxies)->handle($request, fn () => response('ok'));

        $this->assertFalse($request->isSecure());
    }
}

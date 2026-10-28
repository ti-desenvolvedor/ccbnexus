<?php

namespace Tests\Unit;

use App\Support\InternalUrl;
use Illuminate\Http\Request;
use Tests\TestCase;

class InternalUrlTest extends TestCase
{
    public function test_normalize_keeps_internal_paths(): void
    {
        $this->assertSame('/dashboard', InternalUrl::normalize('/dashboard'));
        $this->assertSame('/agenda/events?view=month', InternalUrl::normalize('/agenda/events?view=month'));
    }

    public function test_normalize_rejects_external_and_dangerous_schemes(): void
    {
        $request = Request::create('https://app.test/dashboard', 'GET');
        $this->app->instance('request', $request);
        config(['app.url' => 'https://app.test']);

        $this->assertNull(InternalUrl::normalize('https://evil.test/phish', $request));
        $this->assertNull(InternalUrl::normalize('//evil.test/x', $request));
        $this->assertNull(InternalUrl::normalize('javascript:alert(1)', $request));
        $this->assertNull(InternalUrl::normalize('\\windows\\path', $request));
    }

    public function test_normalize_accepts_absolute_url_of_app_host(): void
    {
        $request = Request::create('https://app.test/dashboard', 'GET');
        config(['app.url' => 'https://app.test']);

        $this->assertSame('/agenda', InternalUrl::normalize('https://app.test/agenda', $request));
    }
}

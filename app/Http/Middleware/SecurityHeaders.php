<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $config = (array) config('nexus.security.headers', []);

        $static = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        foreach ($static as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        $hstsMaxAge = (int) ($config['hsts_max_age'] ?? 0);
        if ($hstsMaxAge > 0 && $request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age='.$hstsMaxAge.'; includeSubDomains');
        }

        $csp = $config['csp'] ?? null;
        if (is_string($csp) && $csp !== '' && ! app()->environment('local')) {
            $name = ($config['csp_report_only'] ?? true)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            if (! $headers->has($name)) {
                $headers->set($name, $csp);
            }
        }

        return $response;
    }
}

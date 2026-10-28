<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * URLs internas da aplicação (path + query), para persistir atalhos sem host.
 */
final class InternalUrl
{
    public static function fromRequest(?Request $request = null): string
    {
        $request ??= request();
        $path = $request->getPathInfo() ?: '/';
        if ($path === '' || $path[0] !== '/') {
            $path = '/'.$path;
        }
        $query = $request->getQueryString();

        return ($query !== null && $query !== '') ? $path.'?'.$query : $path;
    }

    /**
     * Aceita path relativo (`/agenda`) ou URL absoluta do próprio host da app.
     */
    public static function normalize(?string $url, ?Request $request = null): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return self::sanitizePath($url);
        }

        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $request ??= request();
        $allowedHosts = self::allowedHosts($request);
        $candidate = strtolower((string) $parts['host']);
        if (! in_array($candidate, $allowedHosts, true)) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if ($path === '' || $path[0] !== '/') {
            $path = '/'.$path;
        }
        if (isset($parts['query']) && $parts['query'] !== '') {
            $path .= '?'.$parts['query'];
        }

        return self::sanitizePath($path);
    }

    /**
     * @return list<string>
     */
    private static function allowedHosts(Request $request): array
    {
        $hosts = [strtolower($request->getHost())];
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $hosts[] = strtolower($appHost);
        }

        return array_values(array_unique(array_filter($hosts)));
    }

    private static function sanitizePath(string $path): ?string
    {
        if ($path === '' || str_contains($path, '\\') || str_starts_with($path, '//')) {
            return null;
        }
        if (strlen($path) > 500) {
            return null;
        }

        $decoded = rawurldecode($path);
        if (str_contains($decoded, "\0")) {
            return null;
        }

        return $path;
    }
}

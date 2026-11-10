<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Hostinger (e proxies SSL) encaminham o esquema HTTPS via X-Forwarded-*.
     * Os IPs do proxy da hospedagem compartilhada não são publicados, por isso o
     * padrão confia em qualquer origem; X-Forwarded-For pode então ser forjado e
     * não serve como prova de IP em auditoria. Com os IPs conhecidos, defina
     * TRUSTED_PROXIES=ip1,ip2 (ou CIDR).
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = '*';

    protected function proxies()
    {
        $configured = trim((string) config('nexus.security.trusted_proxies', ''));
        if ($configured === '' || $configured === '*') {
            return $this->proxies;
        }

        return array_values(array_filter(array_map('trim', explode(',', $configured))));
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}

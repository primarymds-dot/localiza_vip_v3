<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Proxies confiáveis (Cloudflare / balanceador).
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * Headers usados para detectar IP, host e esquema reais atrás do proxy.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    public function __construct()
    {
        $proxies = config('security.trusted_proxies');

        if ($proxies === '*' || $proxies === '**') {
            $this->proxies = '*';

            return;
        }

        if (is_string($proxies) && $proxies !== '') {
            $this->proxies = array_values(array_filter(array_map('trim', explode(',', $proxies))));

            return;
        }

        if (is_array($proxies)) {
            $this->proxies = $proxies;
        }
    }
}

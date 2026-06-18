<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAdminPanel
{
    /**
     * Restringe rotas administrativas (Master) a IPs da lista de permissão.
     * Quando ADMIN_IP_ALLOWLIST está vazio, o middleware não interfere.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowlist = config('security.admin_ip_allowlist', []);

        if ($allowlist === []) {
            return $next($request);
        }

        $ip = $request->ip();

        if (is_string($ip) && in_array($ip, $allowlist, true)) {
            return $next($request);
        }

        abort(403, 'Acesso não autorizado.');
    }
}

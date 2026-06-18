<?php

namespace App\Http\Middleware;

use Closure;

class SubdomainMiddleware
{
    public function handle($request, Closure $next)
    {
        $subdomain = $this->getSubdomain($request);

        if($subdomain != 'financas') {
            // Defina a variável de sessão com o subdomínio do cliente
            session(['cliente_subdomain' => $subdomain]);
        }

        return $next($request);
    }

    protected function getSubdomain($request)
    {
        $host = $request->getHost();
        $subdomain = explode('.', $host)[0]; // Pega o primeiro segmento como subdomínio.
        return $subdomain;
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\HostSeguro;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockDirectIpAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.block_direct_ip')) {
            return $next($request);
        }

        $host = $request->getHost();

        if (! HostSeguro::ehEnderecoIp($host)) {
            return $next($request);
        }

        $canonico = HostSeguro::hostCanonico();

        if ($canonico !== null && $canonico !== $host) {
            $scheme = config('security.force_https') ? 'https' : $request->getScheme();

            return redirect()->away($scheme . '://' . $canonico . $request->getRequestUri(), 301);
        }

        abort(403, 'Acesso não permitido.');
    }
}

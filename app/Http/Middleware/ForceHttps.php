<?php

namespace App\Http\Middleware;

use App\Support\HostSeguro;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.force_https')) {
            return $next($request);
        }

        if ($request->secure()) {
            return $next($request);
        }

        $host = HostSeguro::hostCanonico() ?? $request->getHost();
        $uri = $request->getRequestUri();

        return redirect()->away('https://' . $host . $uri, 301);
    }
}

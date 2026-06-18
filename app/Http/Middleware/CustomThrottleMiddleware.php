<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class CustomThrottleMiddleware
{
    protected $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1)
    {
        $key = $this->resolveRequestSignature($request);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            return $this->buildException($key, $maxAttempts);
        }

        $this->limiter->hit($key, $decayMinutes);

        return $next($request);
    }

    protected function resolveRequestSignature($request)
    {
        $ip = $request->ip(); // Obtém o IP do cliente
        $allowedIps = ['181.215.135.40']; // IPs permitidos
        if (in_array($ip, $allowedIps)) {   
            // Se o IP estiver na lista permitida, não faremos distinção por IP
            return 'global:' . $request->fingerprint();
        }

        // Se o IP não estiver na lista permitida, continuaremos a limitação de taxa normalmente
        return $ip . '|' . $request->path();
    }

    protected function buildException($key, $maxAttempts)
{
    $retryAfter = $this->limiter->availableIn((string) $key); // Convertendo $key para string

    return response()->json(['message' => 'Too Many Attempts.'], Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => $retryAfter]);
}

    
}

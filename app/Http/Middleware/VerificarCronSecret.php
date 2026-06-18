<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarCronSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('security.cron_secret', '');

        if ($secret === '') {
            if (app()->environment('local', 'testing')) {
                return $next($request);
            }

            abort(503, 'Cron não configurado. Defina CRON_SECRET no ambiente.');
        }

        $token = (string) ($request->header('X-Cron-Secret') ?? $request->query('token', ''));

        if (! hash_equals($secret, $token)) {
            abort(403, 'Acesso não autorizado.');
        }

        return $next($request);
    }
}

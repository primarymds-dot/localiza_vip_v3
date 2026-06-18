<?php

namespace App\Http\Middleware;

use App\Support\UltimoAcesso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrarUltimoAcesso
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400) {
            return;
        }

        if ($request->is('livewire/*', 'storage/*', 'assets/*', 'build/*', '_debugbar/*')) {
            return;
        }

        UltimoAcesso::registrar($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\SessaoMaster;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidarSessaoMaster
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && SessaoMaster::expirada($user)) {
            SessaoMaster::finalizarSessaoAtual();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('login_error', SessaoMaster::mensagemExpiracao());
        }

        if ($user && $user->hasRole('Master')) {
            SessaoMaster::renovar();
        }

        return $next($request);
    }
}

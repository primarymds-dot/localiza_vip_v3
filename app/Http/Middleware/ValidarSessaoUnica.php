<?php

namespace App\Http\Middleware;

use App\Support\SessaoUnica;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ValidarSessaoUnica
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            SessaoUnica::restaurarTokenNaSessao($user->fresh());
        }

        if ($user && SessaoUnica::sessaoInvalida($user->fresh())) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('login_error', SessaoUnica::MENSAGEM_ENCERRADA);
        }

        return $next($request);
    }
}

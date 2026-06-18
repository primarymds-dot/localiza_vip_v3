<?php

namespace App\Http\Middleware;

use App\Support\ControleAcesso;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ValidarAcessoVendedor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('roles');
            $mensagem = ControleAcesso::mensagemBloqueio($user);

            if ($mensagem !== null) {
                Auth::logout();

                return redirect()
                    ->route('login')
                    ->with('login_error', $mensagem);
            }
        }

        return $next($request);
    }
}

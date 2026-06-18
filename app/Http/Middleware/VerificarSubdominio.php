<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarSubdominio
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        $env = env('APP_ENV');

        // Verifique se o usuário está autenticado
        if (Auth::check() && $env == 'production') {
            $usuario = Auth::user();

            // Substitua "dominio" pelo nome real do campo na tabela do cliente
            $subdominioCliente = $usuario->credenciado?->dominio.".financas.click";

            // Obtenha o subdomínio da URL atual
            $urlAtual = $request->getHost();

            // Verifique se o subdomínio na URL atual corresponde ao subdomínio do cliente

            if ($subdominioCliente !== $urlAtual) {
                // Redirecione para o subdomínio correto
                $requestUri = $request->getRequestUri();

                if(!$requestUri || $request == '/') {
                    $requestUri = '/home';
                }
                $novaUrl = "https://$subdominioCliente" . $requestUri;

                return redirect($novaUrl);
            }

        }

        return $next($request);
    }


}

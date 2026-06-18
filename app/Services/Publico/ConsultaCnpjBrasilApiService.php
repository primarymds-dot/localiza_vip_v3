<?php

namespace App\Services\Publico;

use App\Support\ConsultaPublicaHttp;
use App\Support\ConsultaPublicaResult;
use Illuminate\Http\Client\ConnectionException;
use Throwable;

class ConsultaCnpjBrasilApiService
{
    public function buscar(string $cnpj): ConsultaPublicaResult
    {
        $dig = preg_replace('/\D/', '', $cnpj) ?? '';

        if (strlen($dig) !== 14) {
            return ConsultaPublicaResult::falha('CNPJ inválido. Informe 14 dígitos.');
        }

        $url = "https://brasilapi.com.br/api/cnpj/v1/{$dig}";

        try {
            $response = ConsultaPublicaHttp::get('brasilapi', $url, [], 30);
        } catch (ConnectionException $e) {
            return ConsultaPublicaResult::falha(
                ConsultaPublicaHttp::mensagemAmigavel($e),
                $e->getMessage()
            );
        } catch (Throwable $e) {
            return ConsultaPublicaResult::falha(
                ConsultaPublicaHttp::mensagemAmigavel($e),
                $e->getMessage()
            );
        }

        if ($response->status() === 404) {
            return ConsultaPublicaResult::falha('CNPJ não encontrado.', null, 404);
        }

        if ($response->status() === 429) {
            return ConsultaPublicaResult::falha(
                'Muitas consultas em sequência. Aguarde alguns segundos e tente novamente.',
                'brasilapi:429',
                429
            );
        }

        if (! $response->successful()) {
            return ConsultaPublicaResult::falha(
                'A API BrasilAPI retornou um erro. Tente novamente.',
                $response->body(),
                $response->status()
            );
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['cnpj'])) {
            return ConsultaPublicaResult::falha(
                'Resposta inválida da API BrasilAPI.',
                'JSON inválido ou sem cnpj'
            );
        }

        return ConsultaPublicaResult::sucesso($data);
    }
}

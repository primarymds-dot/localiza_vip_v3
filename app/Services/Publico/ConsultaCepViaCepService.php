<?php

namespace App\Services\Publico;

use App\Support\ConsultaPublicaHttp;
use App\Support\ConsultaPublicaResult;
use Illuminate\Http\Client\ConnectionException;
use Throwable;

class ConsultaCepViaCepService
{
    public function buscar(string $cep): ConsultaPublicaResult
    {
        $dig = preg_replace('/\D/', '', $cep) ?? '';

        if (strlen($dig) !== 8) {
            return ConsultaPublicaResult::falha('CEP inválido. Informe 8 dígitos.');
        }

        $url = "https://viacep.com.br/ws/{$dig}/json/";

        try {
            $response = ConsultaPublicaHttp::get('viacep', $url, [], 15);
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
            return ConsultaPublicaResult::falha('CEP não encontrado.', null, 404);
        }

        if (! $response->successful()) {
            return ConsultaPublicaResult::falha(
                'A API ViaCEP retornou um erro. Tente novamente.',
                $response->body(),
                $response->status()
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            return ConsultaPublicaResult::falha(
                'Resposta inválida da API ViaCEP.',
                'JSON inválido'
            );
        }

        if (! empty($data['erro'])) {
            return ConsultaPublicaResult::falha('CEP não encontrado.', 'viacep:erro=true', 404);
        }

        return ConsultaPublicaResult::sucesso($data);
    }
}

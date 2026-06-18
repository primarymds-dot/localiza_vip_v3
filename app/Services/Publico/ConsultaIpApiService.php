<?php

namespace App\Services\Publico;

use App\Support\ConsultaPublicaHttp;
use App\Support\ConsultaPublicaResult;
use Illuminate\Http\Client\ConnectionException;
use Throwable;

class ConsultaIpApiService
{
    private const FIELDS = 'status,message,country,countryCode,region,regionName,city,zip,lat,lon,timezone,isp,org,as,query';

    public function buscar(string $ip): ConsultaPublicaResult
    {
        $ip = trim($ip);

        if ($ip === '') {
            return ConsultaPublicaResult::falha('Informe um endereço IP para consulta.');
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return ConsultaPublicaResult::falha('Endereço IP inválido.');
        }

        $url = "http://ip-api.com/json/{$ip}";

        try {
            $response = ConsultaPublicaHttp::get('ip-api', $url, [
                'lang' => 'pt-BR',
                'fields' => self::FIELDS,
            ], 15);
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

        if (! $response->successful()) {
            return ConsultaPublicaResult::falha(
                'A API ip-api retornou um erro. Tente novamente.',
                $response->body(),
                $response->status()
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            return ConsultaPublicaResult::falha(
                'Resposta inválida da API ip-api.',
                'JSON inválido'
            );
        }

        if (($data['status'] ?? '') === 'fail') {
            $mensagemApi = trim((string) ($data['message'] ?? ''));

            return ConsultaPublicaResult::falha(
                $mensagemApi !== '' ? 'Consulta IP: ' . $mensagemApi : 'IP não encontrado ou consulta bloqueada.',
                'ip-api:fail',
                400
            );
        }

        return ConsultaPublicaResult::sucesso($data);
    }
}

<?php

namespace App\Services\DataCube\Concerns;

use App\Support\ConsultaPublicaResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use App\Services\DataCube\DataCubeHttp;
use Throwable;

trait ExecutaConsultaDataCube
{
    /**
     * @param  array<string, mixed>  $body
     */
    protected function executarPost(string $endpoint, array $body, string $moduloLog): ConsultaPublicaResult
    {
        $timeout = (int) config('services.datacube.timeout', 120);
        @set_time_limit($timeout + 30);

        $token = trim((string) config('services.datacube.token', ''));

        if ($token === '') {
            Log::channel('single')->error('datacube.configuracao_ausente', [
                'modulo' => $moduloLog,
                'motivo' => 'DATACUBE_TOKEN não configurado',
            ]);

            return ConsultaPublicaResult::falha(
                'Consulta temporariamente indisponível. Entre em contato com o suporte.'
            );
        }

        $payload = array_merge(['auth_token' => $token], $body);

        $usuario = trim((string) config('services.datacube.usuario', ''));

        if ($usuario !== '') {
            $payload['usuario'] = $usuario;
        }

        $senha = trim((string) config('services.datacube.senha', ''));

        if ($senha !== '') {
            $payload['senha'] = $senha;
        }

        try {
            $response = DataCubeHttp::postForm(
                $endpoint,
                $payload,
                $timeout
            );
        } catch (ConnectionException $e) {
            return ConsultaPublicaResult::falha(
                DataCubeHttp::mensagemAmigavel($e),
                $e->getMessage()
            );
        } catch (Throwable $e) {
            return ConsultaPublicaResult::falha(
                DataCubeHttp::mensagemAmigavel($e),
                $e->getMessage()
            );
        }

        if (! $response->successful()) {
            Log::channel('single')->warning('datacube.http_falha', [
                'modulo' => $moduloLog,
                'endpoint' => $endpoint,
                'http_status' => $response->status(),
                'corpo' => $response->body(),
            ]);

            return ConsultaPublicaResult::falha(
                'Não foi possível concluir a consulta neste momento. Tente novamente em instantes.',
                $response->body(),
                $response->status()
            );
        }

        $json = $response->json();

        if (! is_array($json)) {
            return ConsultaPublicaResult::falha(
                'Resposta inválida da API de consulta.',
                'JSON inválido'
            );
        }

        return $this->interpretarEnvelope($json, $moduloLog);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function interpretarEnvelope(array $json, string $moduloLog): ConsultaPublicaResult
    {
        $status = $json['status'] ?? false;
        $resultado = $json['result'] ?? null;

        if ($status === false || $status === 'false' || $status === 0) {
            $mensagem = $this->mensagemErroApi($json);

            Log::channel('single')->warning('datacube.consulta.negativa', [
                'modulo' => $moduloLog,
                'mensagem' => $mensagem,
                'request_uid' => $json['request_uid'] ?? null,
            ]);

            return ConsultaPublicaResult::falha($mensagem, json_encode($json, JSON_UNESCAPED_UNICODE));
        }

        if ($resultado === null || $resultado === '' || $resultado === []) {
            return ConsultaPublicaResult::falha(
                'Nenhum dado foi retornado para a consulta informada.',
                json_encode($json, JSON_UNESCAPED_UNICODE)
            );
        }

        Log::channel('single')->info('datacube.consulta.sucesso', [
            'modulo' => $moduloLog,
            'request_uid' => $json['request_uid'] ?? null,
        ]);

        return ConsultaPublicaResult::sucesso([
            'request_uid' => $json['request_uid'] ?? null,
            'paid' => $json['paid'] ?? null,
            'result' => $resultado,
            'raw' => $json,
        ]);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function mensagemErroApi(array $json): string
    {
        $msg = trim((string) ($json['msg'] ?? $json['message'] ?? $json['mensagem'] ?? ''));

        if ($msg === '') {
            return 'Não foi possível localizar dados para a consulta informada.';
        }

        $normalizada = mb_strtolower($msg);

        if (str_contains($normalizada, 'token')) {
            return 'Falha de autenticação com o provedor de consultas. Entre em contato com o suporte.';
        }

        if (str_contains($normalizada, 'whitelist') || str_contains($normalizada, 'ip')) {
            return 'Serviço de consulta indisponível no momento. Entre em contato com o suporte.';
        }

        if (str_contains($normalizada, 'manuten')) {
            return 'O serviço de consulta está em manutenção. Tente novamente mais tarde.';
        }

        if (str_contains($normalizada, 'não encontrado') || str_contains($normalizada, 'nao encontrado')) {
            return 'Nenhum registro encontrado para os dados informados.';
        }

        return 'Não foi possível concluir a consulta. Tente novamente em instantes.';
    }
}

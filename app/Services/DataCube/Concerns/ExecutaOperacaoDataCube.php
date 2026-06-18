<?php

namespace App\Services\DataCube\Concerns;

use App\Support\ConsultaPublicaResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use App\Services\DataCube\DataCubeHttp;
use Throwable;

trait ExecutaOperacaoDataCube
{
    use ExecutaConsultaDataCube;

    /**
     * @param  array<string, mixed>  $body
     */
    protected function executarOperacao(string $endpoint, array $body, string $moduloLog): ConsultaPublicaResult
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
                'Não foi possível concluir a operação neste momento. Tente novamente em instantes.',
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

        return $this->interpretarOperacao($json, $moduloLog);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function interpretarOperacao(array $json, string $moduloLog): ConsultaPublicaResult
    {
        $status = $json['status'] ?? false;

        if ($status === false || $status === 'false' || $status === 0) {
            $mensagem = $this->mensagemErroApi($json);

            Log::channel('single')->warning('datacube.operacao.negativa', [
                'modulo' => $moduloLog,
                'mensagem' => $mensagem,
                'request_uid' => $json['request_uid'] ?? null,
            ]);

            return ConsultaPublicaResult::falha($mensagem, json_encode($json, JSON_UNESCAPED_UNICODE));
        }

        Log::channel('single')->info('datacube.operacao.sucesso', [
            'modulo' => $moduloLog,
            'request_uid' => $json['request_uid'] ?? null,
        ]);

        $resultado = $json['result'] ?? null;

        if ($resultado === null || $resultado === '') {
            $resultado = [
                'msg' => $json['msg'] ?? $json['message'] ?? $json['mensagem'] ?? 'Operação concluída com sucesso.',
                'request_uid' => $json['request_uid'] ?? null,
            ];
        }

        return ConsultaPublicaResult::sucesso([
            'request_uid' => $json['request_uid'] ?? null,
            'paid' => $json['paid'] ?? null,
            'result' => $resultado,
            'raw' => $json,
        ]);
    }
}

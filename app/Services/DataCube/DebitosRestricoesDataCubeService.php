<?php



namespace App\Services\DataCube;



use App\Support\ConsultaPublicaResult;

use Illuminate\Http\Client\ConnectionException;

use Illuminate\Support\Facades\Log;

use Throwable;



class DebitosRestricoesDataCubeService

{

    public function buscarPorPlaca(string $placa): ConsultaPublicaResult

    {

        $timeout = (int) config('services.datacube.timeout', 120);

        @set_time_limit($timeout + 30);



        $placaNormalizada = $this->normalizarPlaca($placa);



        if (strlen($placaNormalizada) !== 7) {

            return ConsultaPublicaResult::falha('Placa inválida. Informe uma placa com 7 caracteres.');

        }



        $token = trim((string) config('services.datacube.token', ''));



        if ($token === '') {

            Log::channel('single')->error('datacube.configuracao_ausente', [

                'modulo' => 'debitos_restricoes',

                'motivo' => 'DATACUBE_TOKEN não configurado',

            ]);



            return ConsultaPublicaResult::falha(

                'Consulta temporariamente indisponível. Entre em contato com o suporte.'

            );

        }



        $endpoint = (string) config(

            'services.datacube.debitos_restricoes_path',

            'veiculos/bin-estadual'

        );



        $body = [

            'auth_token' => $token,

            'placa' => $placaNormalizada,

        ];



        $usuario = trim((string) config('services.datacube.usuario', ''));



        if ($usuario !== '') {

            $body['usuario'] = $usuario;

        }



        $senha = trim((string) config('services.datacube.senha', ''));



        if ($senha !== '') {

            $body['senha'] = $senha;

        }



        try {

            $response = DataCubeHttp::postForm(

                $endpoint,

                $body,

                (int) config('services.datacube.timeout', 120)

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

                'modulo' => 'debitos_restricoes',

                'placa' => $placaNormalizada,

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



        return $this->interpretarResposta($json, $placaNormalizada);

    }



    /**

     * @param  array<string, mixed>  $json

     */

    private function interpretarResposta(array $json, string $placa): ConsultaPublicaResult

    {

        $status = $json['status'] ?? false;

        $resultado = $json['result'] ?? null;



        if ($status === false || $status === 'false' || $status === 0) {

            $mensagem = $this->mensagemErroApi($json);



            Log::channel('single')->warning('datacube.debitos_restricoes.negativa', [

                'placa' => $placa,

                'mensagem' => $mensagem,

                'request_uid' => $json['request_uid'] ?? null,

                'corpo' => $json,

            ]);



            return ConsultaPublicaResult::falha($mensagem, json_encode($json, JSON_UNESCAPED_UNICODE));

        }



        if (! is_array($resultado) || $resultado === []) {

            return ConsultaPublicaResult::falha(

                'Nenhum dado foi retornado para a placa informada.',

                json_encode($json, JSON_UNESCAPED_UNICODE)

            );

        }



        Log::channel('single')->info('datacube.debitos_restricoes.sucesso', [

            'placa' => $placa,

            'request_uid' => $json['request_uid'] ?? null,

            'blocos' => array_keys($resultado),

        ]);



        return ConsultaPublicaResult::sucesso([

            'placa' => $placa,

            'request_uid' => $json['request_uid'] ?? null,

            'paid' => $json['paid'] ?? null,

            'result' => $resultado,

            'raw' => $json,

        ]);

    }



    /**

     * @param  array<string, mixed>  $json

     */

    private function mensagemErroApi(array $json): string

    {

        $msg = trim((string) ($json['msg'] ?? $json['message'] ?? $json['mensagem'] ?? ''));



        if ($msg === '') {

            return 'Não foi possível localizar dados para a placa informada.';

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

            return 'Veículo não encontrado para a placa informada.';

        }



        return 'Não foi possível concluir a consulta. Tente novamente em instantes.';

    }



    private function normalizarPlaca(string $placa): string

    {

        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($placa)) ?? '';



        return strtoupper($limpo);

    }

}



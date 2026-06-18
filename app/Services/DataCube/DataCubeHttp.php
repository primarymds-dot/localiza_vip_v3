<?php



namespace App\Services\DataCube;



use App\Support\ConsultaPublicaHttp;

use Illuminate\Http\Client\ConnectionException;

use Illuminate\Http\Client\Response;

use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Log;

use Illuminate\Support\Str;

use Throwable;



class DataCubeHttp

{

    public static function postForm(string $endpoint, array $body, int $timeout = 120): Response

    {

        $url = self::montarUrl($endpoint);



        Log::channel('single')->info('datacube.requisicao', [

            'url' => $url,

            'parametros' => array_keys($body),

            'placa' => $body['placa'] ?? null,

        ]);



        $ultimoErro = null;

        $estrategias = self::estrategiasSsl();



        foreach ($estrategias as $indice => $estrategia) {

            Log::channel('single')->info('datacube.ssl_tentativa', [

                'url' => $url,

                'estrategia' => $estrategia['nome'],

                'tentativa' => $indice + 1,

                'total' => count($estrategias),

            ]);



            try {

                $response = self::cliente($timeout, $estrategia)

                    ->asForm()

                    ->post($url, $body);



                self::logResposta($url, $response, $estrategia['nome']);



                return $response;

            } catch (Throwable $e) {

                $ultimoErro = $e;

                self::logExcecao($url, $e, $estrategia, $indice + 1);



                if (! self::ehErroSsl($e) || $indice === array_key_last($estrategias)) {

                    throw $e;

                }



                Log::channel('single')->warning('datacube.ssl_retry', [

                    'url' => $url,

                    'estrategia_falhou' => $estrategia['nome'],

                    'proximo_indice' => $indice + 2,

                ]);

            }

        }



        throw $ultimoErro ?? new \RuntimeException('Falha ao consultar API DataCube.');

    }



    public static function mensagemAmigavel(Throwable $e): string

    {

        return ConsultaPublicaHttp::mensagemAmigavel($e);

    }



    private static function montarUrl(string $endpoint): string

    {

        $base = rtrim((string) config('services.datacube.url', ''), '/');

        $path = ltrim($endpoint, '/');



        return "{$base}/{$path}";

    }



    /**

     * @param  array{nome: string, verify: bool|string, curl?: array<int, int>}  $estrategia

     */

    private static function cliente(int $timeout, array $estrategia): \Illuminate\Http\Client\PendingRequest

    {

        $options = [

            'verify' => $estrategia['verify'],

            'connect_timeout' => 10,

        ];



        if (! empty($estrategia['curl'])) {

            $options['curl'] = $estrategia['curl'];

        }



        return Http::timeout($timeout)

            ->retry(1, 500, function ($exception) {

                return $exception instanceof ConnectionException;

            }, throw: false)

            ->withHeaders([

                'User-Agent' => 'LocalizaVIP/1.0 (datacube)',

                'Accept' => 'application/json',

            ])

            ->withOptions($options);

    }



    private static function logResposta(string $url, Response $response, string $estrategia): void

    {

        Log::channel('single')->info('datacube.resposta', [

            'url' => $url,

            'http_status' => $response->status(),

            'sucesso_http' => $response->successful(),

            'ssl_estrategia' => $estrategia,

            'corpo_resumo' => Str::limit($response->body(), 1200),

        ]);

    }



    /**

     * @param  array{nome: string, verify: bool|string, curl?: array<int, int>}  $estrategia

     */

    private static function logExcecao(string $url, Throwable $e, array $estrategia, int $tentativa): void

    {

        Log::channel('single')->error('datacube.excecao', [

            'url' => $url,

            'tentativa' => $tentativa,

            'estrategia' => $estrategia['nome'],

            'tipo' => $e::class,

            'mensagem' => $e->getMessage(),

            'ssl_erro' => self::ehErroSsl($e),

        ]);

    }



    private static function ehErroSsl(Throwable $e): bool

    {

        $mensagem = strtolower($e->getMessage());



        return str_contains($mensagem, 'ssl')

            || str_contains($mensagem, 'certificate')

            || str_contains($mensagem, 'curl error 60');

    }



    /**

     * PEM antes do cert store nativo do Windows — evita hang em handshake SSL.

     *

     * @return array<int, array{nome: string, verify: bool|string, curl?: array<int, int>}>

     */

    private static function estrategiasSsl(): array

    {

        $estrategias = [];



        foreach (self::caminhosCertificadoPem() as $path) {

            $estrategias[] = [

                'nome' => 'pem:' . basename($path),

                'verify' => $path,

            ];

        }



        if (PHP_OS_FAMILY === 'Windows' && defined('CURLOPT_SSL_OPTIONS')) {

            $estrategias[] = [

                'nome' => 'windows_cert_store',

                'verify' => true,

                'curl' => [

                    CURLOPT_SSL_OPTIONS => defined('CURLSSLOPT_NATIVE_CA') ? CURLSSLOPT_NATIVE_CA : 16,

                ],

            ];

        }



        $estrategias[] = [

            'nome' => 'verify_default',

            'verify' => true,

        ];



        return $estrategias;

    }



    /**

     * @return array<int, string>

     */

    private static function caminhosCertificadoPem(): array

    {

        $candidatos = [];



        $configured = config('services.datacube.ca_bundle') ?: config('services.consulta_publica.ca_bundle');



        if (is_string($configured) && $configured !== '') {

            $candidatos[] = self::normalizarCaminho($configured);

        }



        $candidatos = array_merge($candidatos, [

            base_path('storage/app/cacert.pem'),

            'C:\\certs\\cacert.pem',

            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',

        ]);



        foreach (['curl.cainfo', 'openssl.cafile'] as $iniKey) {

            $ini = ini_get($iniKey);



            if (is_string($ini) && $ini !== '') {

                $candidatos[] = self::normalizarCaminho($ini);

            }

        }



        $validos = [];



        foreach (array_values(array_unique($candidatos)) as $path) {

            if (! is_string($path) || $path === '') {

                continue;

            }



            $real = realpath($path);



            if ($real !== false && is_readable($real)) {

                $validos[] = str_replace('\\', '/', $real);

            }

        }



        return $validos;

    }



    private static function normalizarCaminho(string $path): string

    {

        $path = trim($path, " \t\n\r\0\x0B\"'");



        if (! str_starts_with($path, DIRECTORY_SEPARATOR) && ! preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {

            return base_path($path);

        }



        return $path;

    }

}



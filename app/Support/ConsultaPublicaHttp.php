<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ConsultaPublicaHttp
{
    private static ?string $ultimoCaUtilizado = null;

    private static ?string $ultimaEstrategiaSsl = null;

    public static function get(string $api, string $url, array $query = [], int $timeout = 25): Response
    {
        self::logRequisicao($api, $url, $query);

        $estrategias = self::estrategiasSsl();
        $ultimoErro = null;

        foreach ($estrategias as $indice => $estrategia) {
            self::$ultimaEstrategiaSsl = $estrategia['nome'];
            self::$ultimoCaUtilizado = is_string($estrategia['verify']) ? $estrategia['verify'] : null;

            self::logSslTentativa(
                $api,
                $url,
                $estrategia,
                $indice + 1,
                count($estrategias)
            );

            try {
                $response = self::cliente($timeout, $estrategia)->get($url, $query);
                self::logResposta($api, $url, $response);

                return $response;
            } catch (Throwable $e) {
                $ultimoErro = $e;
                self::logExcecao($api, $url, $e, $estrategia, $indice + 1, count($estrategias));

                if (! self::ehErroSsl($e) || $indice === array_key_last($estrategias)) {
                    throw $e;
                }

                Log::channel('single')->warning('consulta_publica.ssl_retry', [
                    'api' => $api,
                    'url' => $url,
                    'estrategia_falhou' => $estrategia['nome'],
                    'proximo_indice' => $indice + 2,
                ]);
            }
        }

        throw $ultimoErro ?? new \RuntimeException('Falha ao consultar API pública.');
    }

    public static function mensagemAmigavel(Throwable $e): string
    {
        $mensagem = $e->getMessage();

        if ($e instanceof ConnectionException) {
            return 'Não foi possível conectar à API. Verifique sua internet ou tente novamente em instantes.';
        }

        if (self::ehErroSsl($e)) {
            return 'Erro de certificado SSL ao consultar a API. Verifique a configuração curl.cainfo/openssl.cafile do PHP.';
        }

        if (str_contains(strtolower($mensagem), 'timed out') || str_contains(strtolower($mensagem), 'timeout')) {
            return 'A consulta excedeu o tempo limite. Tente novamente.';
        }

        return 'Falha ao consultar a API externa. Tente novamente.';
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
            ->retry(2, 300, function ($exception) {
                return $exception instanceof ConnectionException;
            }, throw: false)
            ->withHeaders([
                'User-Agent' => 'LocalizaVIP/1.0 (consulta-publica)',
                'Accept' => 'application/json',
            ])
            ->withOptions($options);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private static function logRequisicao(string $api, string $url, array $query = []): void
    {
        Log::channel('single')->info('consulta_publica.requisicao', [
            'api' => $api,
            'url' => $url,
            'query' => $query,
            'php' => self::infoPhpRuntime(),
            'php_ini_ssl' => self::infoPhpSsl(),
        ]);
    }

    private static function logResposta(string $api, string $url, Response $response): void
    {
        Log::channel('single')->info('consulta_publica.resposta', [
            'api' => $api,
            'url' => $url,
            'http_status' => $response->status(),
            'sucesso_http' => $response->successful(),
            'ssl_estrategia' => self::$ultimaEstrategiaSsl,
            'ssl_ca' => self::$ultimoCaUtilizado,
            'corpo_resumo' => Str::limit($response->body(), 800),
        ]);
    }

    /**
     * @param  array{nome: string, verify: bool|string, curl?: array<int, int>}  $estrategia
     */
    private static function logSslTentativa(
        string $api,
        string $url,
        array $estrategia,
        int $tentativa,
        int $total
    ): void {
        $verify = $estrategia['verify'];

        Log::channel('single')->info('consulta_publica.ssl_tentativa', [
            'api' => $api,
            'url' => $url,
            'estrategia' => $estrategia['nome'],
            'tentativa' => $tentativa,
            'total_estrategias' => $total,
            'verify' => is_string($verify) ? $verify : (is_bool($verify) ? ($verify ? 'true' : 'false') : null),
            'ca_existe' => is_string($verify) ? is_file($verify) : null,
            'ca_legivel' => is_string($verify) ? is_readable($verify) : null,
            'curl_opts' => array_keys($estrategia['curl'] ?? []),
        ]);
    }

    /**
     * @param  array{nome: string, verify: bool|string, curl?: array<int, int>}|null  $estrategia
     */
    private static function logExcecao(
        string $api,
        string $url,
        Throwable $e,
        ?array $estrategia = null,
        ?int $tentativa = null,
        ?int $total = null
    ): void {
        $contexto = [
            'api' => $api,
            'url' => $url,
            'tipo' => $e::class,
            'mensagem' => $e->getMessage(),
            'ssl_erro' => self::ehErroSsl($e),
            'estrategia' => $estrategia['nome'] ?? self::$ultimaEstrategiaSsl,
            'ca_bundle' => is_string($estrategia['verify'] ?? null) ? $estrategia['verify'] : self::$ultimoCaUtilizado,
            'php' => self::infoPhpRuntime(),
            'php_ini_ssl' => self::infoPhpSsl(),
            'curl_version' => function_exists('curl_version') ? curl_version() : null,
        ];

        if ($tentativa !== null) {
            $contexto['tentativa'] = $tentativa;
            $contexto['total_estrategias'] = $total;
        }

        if ($e instanceof RequestException && $e->response !== null) {
            $contexto['http_status'] = $e->response->status();
        }

        Log::channel('single')->error('consulta_publica.excecao', $contexto);
    }

    private static function ehErroSsl(Throwable $e): bool
    {
        $mensagem = strtolower($e->getMessage());

        return str_contains($mensagem, 'ssl')
            || str_contains($mensagem, 'certificate')
            || str_contains($mensagem, 'curl error 60');
    }

    /**
     * @return array<string, mixed>
     */
    private static function infoPhpRuntime(): array
    {
        return [
            'version' => PHP_VERSION,
            'binary' => PHP_BINARY,
            'sapi' => PHP_SAPI,
            'ini_loaded' => php_ini_loaded_file() ?: null,
            'os' => PHP_OS_FAMILY,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function infoPhpSsl(): array
    {
        return [
            'curl_cainfo' => ini_get('curl.cainfo') ?: null,
            'openssl_cafile' => ini_get('openssl.cafile') ?: null,
            'openssl_capath' => ini_get('openssl.capath') ?: null,
        ];
    }

    /**
     * Estratégias SSL em ordem de prioridade.
     *
     * @return array<int, array{nome: string, verify: bool|string, curl?: array<int, int>}>
     */
    private static function estrategiasSsl(): array
    {
        $estrategias = [];

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLOPT_SSL_OPTIONS')) {
            $estrategias[] = [
                'nome' => 'windows_cert_store',
                'verify' => true,
                'curl' => [
                    CURLOPT_SSL_OPTIONS => defined('CURLSSLOPT_NATIVE_CA') ? CURLSSLOPT_NATIVE_CA : 16,
                ],
            ];
        }

        foreach (self::caminhosCertificadoPem() as $path) {
            $estrategias[] = [
                'nome' => 'pem:' . basename($path),
                'verify' => $path,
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

        $configured = config('services.consulta_publica.ca_bundle');

        if (is_string($configured) && $configured !== '') {
            $candidatos[] = self::normalizarCaminho($configured);
        }

        $phpDir = dirname(PHP_BINARY);

        $candidatos = array_merge($candidatos, [
            base_path('storage/app/cacert.pem'),
            'C:\\certs\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            dirname($phpDir) . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt',
            'C:\\xampp\\phpMyAdmin\\vendor\\composer\\ca-bundle\\res\\cacert.pem',
            'C:\\laragon\\etc\\ssl\\cacert.pem',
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

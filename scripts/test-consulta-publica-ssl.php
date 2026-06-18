<?php

/**
 * Testa SSL e consultas das APIs públicas (CEP, CNPJ, IP).
 * Uso: C:\xampp\php\php.exe scripts\test-consulta-publica-ssl.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Publico\ConsultaCepViaCepService;
use App\Services\Publico\ConsultaCnpjBrasilApiService;
use App\Services\Publico\ConsultaIpApiService;

echo "=== Diagnóstico SSL / Consultas Públicas ===\n\n";
echo 'php.ini: ' . (php_ini_loaded_file() ?: 'não encontrado') . "\n";
echo 'curl.cainfo: ' . (ini_get('curl.cainfo') ?: '(vazio)') . "\n";
echo 'openssl.cafile: ' . (ini_get('openssl.cafile') ?: '(vazio)') . "\n";

if (function_exists('curl_version')) {
    $cv = curl_version();
    echo 'curl SSL: ' . ($cv['ssl_version'] ?? '?') . "\n";
}

$caPaths = [
    getenv('CURL_CA_BUNDLE') ?: null,
    __DIR__ . '/../storage/app/cacert.pem',
    'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
];

echo "\nBundles CA:\n";
foreach (array_filter($caPaths) as $path) {
    $ok = is_file($path) && is_readable($path);
    echo ($ok ? '[OK] ' : '[--] ') . $path . "\n";
}

$casos = [
    'CEP (ViaCEP)' => fn () => app(ConsultaCepViaCepService::class)->buscar('01310100'),
    'CNPJ (BrasilAPI)' => fn () => app(ConsultaCnpjBrasilApiService::class)->buscar('19131243000197'),
    'IP (ip-api)' => fn () => app(ConsultaIpApiService::class)->buscar('8.8.8.8'),
];

echo "\nConsultas:\n";
$ok = 0;
$fail = 0;

foreach ($casos as $nome => $callback) {
    try {
        $resultado = $callback();

        if ($resultado->sucesso) {
            echo "[OK] {$nome}\n";
            $ok++;
        } else {
            echo "[FALHA] {$nome}: {$resultado->mensagem}\n";
            if ($resultado->erroTecnico) {
                echo "       Técnico: {$resultado->erroTecnico}\n";
            }
            $fail++;
        }
    } catch (Throwable $e) {
        echo "[ERRO] {$nome}: {$e->getMessage()}\n";
        $fail++;
    }
}

echo "\nResumo: {$ok} OK, {$fail} falha(s)\n";
exit($fail > 0 ? 1 : 0);

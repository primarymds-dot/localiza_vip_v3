<?php

namespace App\Console\Commands;

use App\Services\Publico\ConsultaCepViaCepService;
use App\Services\Publico\ConsultaCnpjBrasilApiService;
use App\Services\Publico\ConsultaIpApiService;
use App\Support\ApresentacaoConsultaPublica;
use Illuminate\Console\Command;

class TestConsultaPublicaCommand extends Command
{
    protected $signature = 'consulta-publica:test
                            {--cnpj=19131243000197 : CNPJ para teste real}
                            {--cep=01310100 : CEP para teste}
                            {--ip=8.8.8.8 : IP para teste}';

    protected $description = 'Testa SSL e consultas das APIs públicas (CEP, CNPJ, IP)';

    public function handle(): int
    {
        $this->info('=== Diagnóstico PHP / SSL ===');
        $this->line('PHP: ' . PHP_VERSION . ' (' . PHP_SAPI . ')');
        $this->line('Binary: ' . PHP_BINARY);
        $this->line('php.ini: ' . (php_ini_loaded_file() ?: '(não encontrado)'));
        $this->line('curl.cainfo: ' . (ini_get('curl.cainfo') ?: '(vazio)'));
        $this->line('openssl.cafile: ' . (ini_get('openssl.cafile') ?: '(vazio)'));

        if (function_exists('curl_version')) {
            $cv = curl_version();
            $this->line('cURL SSL: ' . ($cv['ssl_version'] ?? '?'));
        }

        $this->newLine();
        $this->info('=== Consultas reais ===');

        $falhas = 0;

        $falhas += $this->testarCnpj((string) $this->option('cnpj'));
        $falhas += $this->testarCep((string) $this->option('cep'));
        $falhas += $this->testarIp((string) $this->option('ip'));

        $this->newLine();

        if ($falhas > 0) {
            $this->error("Concluído com {$falhas} falha(s). Verifique storage/logs/laravel.log");

            return self::FAILURE;
        }

        $this->info('Todas as APIs públicas responderam com sucesso.');

        return self::SUCCESS;
    }

    private function testarCnpj(string $cnpj): int
    {
        $this->line('CNPJ (BrasilAPI): ' . $cnpj);

        $resultado = app(ConsultaCnpjBrasilApiService::class)->buscar($cnpj);

        if (! $resultado->sucesso) {
            $this->error('  FALHA: ' . $resultado->mensagem);
            if ($resultado->erroTecnico) {
                $this->line('  Técnico: ' . $resultado->erroTecnico);
            }

            return 1;
        }

        $raw = $resultado->dados ?? [];
        $normalizado = ApresentacaoConsultaPublica::normalizarCnpj($raw);

        $this->info('  OK — JSON recebido');
        $this->line('  razao_social: ' . ($raw['razao_social'] ?? '(ausente)'));
        $this->line('  cnpj: ' . ($raw['cnpj'] ?? '(ausente)'));
        $this->line('  campos_normalizados: ' . count($normalizado));

        return 0;
    }

    private function testarCep(string $cep): int
    {
        $this->line('CEP (ViaCEP): ' . $cep);

        $resultado = app(ConsultaCepViaCepService::class)->buscar($cep);

        if (! $resultado->sucesso) {
            $this->error('  FALHA: ' . $resultado->mensagem);

            return 1;
        }

        $raw = $resultado->dados ?? [];
        $this->info('  OK — JSON recebido');
        $this->line('  logradouro: ' . ($raw['logradouro'] ?? '(ausente)'));
        $this->line('  localidade: ' . ($raw['localidade'] ?? '(ausente)'));

        return 0;
    }

    private function testarIp(string $ip): int
    {
        $this->line('IP (ip-api): ' . $ip);

        $resultado = app(ConsultaIpApiService::class)->buscar($ip);

        if (! $resultado->sucesso) {
            $this->error('  FALHA: ' . $resultado->mensagem);

            return 1;
        }

        $raw = $resultado->dados ?? [];
        $this->info('  OK — JSON recebido');
        $this->line('  country: ' . ($raw['country'] ?? '(ausente)'));
        $this->line('  query: ' . ($raw['query'] ?? '(ausente)'));

        return 0;
    }
}

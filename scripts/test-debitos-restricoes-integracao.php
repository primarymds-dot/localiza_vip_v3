<?php

/**
 * Testa integração Débitos e Restrições (DataCube bin-estadual).
 * Uso: php scripts/test-debitos-restricoes-integracao.php [PLACA]
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\BuscarDadosController;
use App\Services\DataCube\DebitosRestricoesDataCubeService;
use App\Support\ApresentacaoDebitosRestricoes;
use Barryvdh\DomPDF\Facade\Pdf;

$placa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $argv[1] ?? 'MHW8G85') ?? 'MHW8G85');

echo "=== Teste Débitos e Restrições (DataCube) ===\n\n";
echo "Placa: {$placa}\n";
echo "Endpoint: " . config('services.datacube.debitos_restricoes_path') . "\n\n";

$relatorio = [
    'api_sucesso' => false,
    'http_status' => null,
    'secoes' => 0,
    'campos' => [],
    'controller_ok' => false,
    'pdf_ok' => false,
    'erros' => [],
];

try {
    $resultado = app(DebitosRestricoesDataCubeService::class)->buscarPorPlaca($placa);
    $relatorio['http_status'] = $resultado->httpStatus ?? ($resultado->sucesso ? 200 : 400);

    echo "API sucesso: " . ($resultado->sucesso ? 'sim' : 'não') . "\n";
    echo "HTTP: {$relatorio['http_status']}\n";
    echo "Mensagem: {$resultado->mensagem}\n";

    if ($resultado->sucesso) {
        $relatorio['api_sucesso'] = true;
        $payload = [
            'modulo' => 'debitos_restricoes',
            'campo' => $placa,
            'tipo' => 'debitos_restricoes',
            'placa' => $placa,
            'result' => $resultado->dados['result'] ?? [],
            'raw' => $resultado->dados['raw'] ?? [],
        ];
        $apresentacao = ApresentacaoDebitosRestricoes::fromPayload($payload);

        if ($apresentacao !== null) {
            $relatorio['secoes'] = count($apresentacao['secoes'] ?? []);
            foreach ($apresentacao['secoes'] ?? [] as $secao) {
                foreach (array_keys($secao['campos'] ?? []) as $campo) {
                    $relatorio['campos'][] = $campo;
                }
            }
            echo "Seções: {$relatorio['secoes']}\n";
            echo "Campos: " . implode(', ', $relatorio['campos']) . "\n";

            $pdf = Pdf::loadView('pdf.consulta-resultado', [
                'titulo' => 'Consulta DEBITOS_RESTRICOES',
                'campo' => $placa,
                'data' => now()->format('d/m/Y H:i'),
                'usuario' => 'Teste',
                'texto' => ApresentacaoDebitosRestricoes::formatarTexto($apresentacao),
                'secoesVeicular' => $apresentacao['secoes'] ?? [],
                'secoesPublico' => null,
            ]);
            $relatorio['pdf_ok'] = strlen($pdf->output()) > 500;
            echo "PDF: " . ($relatorio['pdf_ok'] ? 'ok' : 'falhou') . "\n";
        } else {
            $relatorio['erros'][] = 'Apresentação retornou null';
        }

        $buscar = (new BuscarDadosController())->consulta([
            'modulo' => 'debitos_restricoes',
            'campo' => $placa,
            'painel' => true,
        ]);
        $relatorio['controller_ok'] = ($buscar['status'] ?? 0) === 200;
        echo "Controller: " . ($relatorio['controller_ok'] ? 'ok' : 'falhou') . "\n";
    } else {
        $relatorio['erros'][] = $resultado->mensagem;
        if ($resultado->erroTecnico) {
            echo "Erro técnico: " . substr((string) $resultado->erroTecnico, 0, 400) . "\n";
        }
    }
} catch (Throwable $e) {
    $relatorio['erros'][] = $e->getMessage();
    echo "ERRO: {$e->getMessage()}\n";
}

echo "\n=== RESUMO ===\n";
echo json_encode($relatorio, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

exit($relatorio['api_sucesso'] && $relatorio['controller_ok'] ? 0 : 1);

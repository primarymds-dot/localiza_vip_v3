<?php

/**
 * Valida integração DataCube (Consulta Completa / BIN Estadual).
 * Uso: php scripts/test-datacube-integracao.php [PLACA]
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\BuscarDadosController;
use App\Models\Historico_consulta;
use App\Models\Modulo;
use App\Models\User;
use App\Services\DataCube\ConsultaCompletaDataCubeService;
use App\Support\ApresentacaoConsultaCompleta;
use App\Support\CobrancaConsultaModulo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;

$placa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $argv[1] ?? 'RIO2A18') ?? 'RIO2A18');

echo "=== Validação Integração DataCube ===\n\n";

$relatorio = [
    'config_ok' => false,
    'endpoint' => null,
    'http_status' => null,
    'auth_token_enviado' => false,
    'api_sucesso' => false,
    'processamento_ok' => false,
    'historico_ok' => false,
    'cobranca_ok' => false,
    'pdf_ok' => false,
    'problemas' => [],
    'correcoes' => [],
];

// 1. Config
$url = config('services.datacube.url');
$token = config('services.datacube.token');
$timeout = config('services.datacube.timeout');
$path = config('services.datacube.consulta_completa_path');

echo "Config:\n";
echo "  DATACUBE_URL: {$url}\n";
echo "  DATACUBE_TOKEN: " . ($token ? substr($token, 0, 8) . '...' : '(vazio)') . "\n";
echo "  DATACUBE_TIMEOUT: {$timeout}\n";
echo "  DATACUBE_CONSULTA_COMPLETA_PATH: {$path}\n\n";

$relatorio['endpoint'] = rtrim((string) $url, '/') . '/' . ltrim((string) $path, '/');

if ($token === '' || $token === null) {
    $relatorio['problemas'][] = 'DATACUBE_TOKEN não carregado após config:clear';
} elseif ($url === '' || $url === null) {
    $relatorio['problemas'][] = 'DATACUBE_URL não configurada';
} else {
    $relatorio['config_ok'] = true;
}

// 2. Verificar auth_token no body (Http::fake)
if ($relatorio['config_ok']) {
    $capturado = null;
    Http::fake(function ($request) use (&$capturado, $relatorio) {
        $capturado = [
            'method' => $request->method(),
            'url' => (string) $request->url(),
            'body' => $request->data(),
        ];

        return Http::response([
            'status' => true,
            'paid' => true,
            'request_uid' => 'test-fake-uid',
            'result' => [
                'dados_do_veiculo' => [
                    'placa' => 'RIO2A18',
                    'marca' => 'TESTE',
                    'modelo' => 'FAKE',
                ],
            ],
        ], 200);
    });

    $fakeResult = app(ConsultaCompletaDataCubeService::class)->buscarPorPlaca($placa);

    Http::fake(); // reset

    if ($capturado !== null) {
        $relatorio['auth_token_enviado'] = ($capturado['body']['auth_token'] ?? '') === $token;
        $relatorio['endpoint_fake'] = $capturado['url'];
        $relatorio['method_fake'] = $capturado['method'];

        echo "Verificação auth_token (Http::fake):\n";
        echo "  Método: {$capturado['method']}\n";
        echo "  URL: {$capturado['url']}\n";
        echo "  auth_token presente: " . (isset($capturado['body']['auth_token']) ? 'sim' : 'não') . "\n";
        echo "  auth_token correto: " . ($relatorio['auth_token_enviado'] ? 'sim' : 'não') . "\n";
        echo "  placa no body: " . ($capturado['body']['placa'] ?? '(ausente)') . "\n\n";

        if ($capturado['method'] !== 'POST') {
            $relatorio['problemas'][] = 'Método HTTP incorreto (esperado POST)';
        }
        if (! str_contains($capturado['url'], 'veiculos/bin-estadual')) {
            $relatorio['problemas'][] = 'Endpoint incorreto no fake: ' . $capturado['url'];
        }
        if (! $relatorio['auth_token_enviado']) {
            $relatorio['problemas'][] = 'auth_token não corresponde ao DATACUBE_TOKEN';
        }
    } else {
        $relatorio['problemas'][] = 'Http::fake não capturou requisição';
    }
}

// 3. Chamada real à API
echo "Consulta real (placa: {$placa}):\n";

try {
    $resultado = app(ConsultaCompletaDataCubeService::class)->buscarPorPlaca($placa);
    $relatorio['http_status'] = $resultado->httpStatus ?? ($resultado->sucesso ? 200 : 400);

    echo "  Sucesso API: " . ($resultado->sucesso ? 'sim' : 'não') . "\n";
    echo "  HTTP status: " . ($relatorio['http_status'] ?? 'n/d') . "\n";
    echo "  Mensagem: {$resultado->mensagem}\n";

    if ($resultado->sucesso) {
        $relatorio['api_sucesso'] = true;
        $dados = $resultado->dados;
        $blocos = is_array($dados['result'] ?? null) ? array_keys($dados['result']) : [];
        echo "  Blocos retornados: " . implode(', ', $blocos) . "\n";
        echo "  request_uid: " . ($dados['request_uid'] ?? 'n/d') . "\n";
    } else {
        $relatorio['problemas'][] = 'API retornou falha: ' . $resultado->mensagem;
        if ($resultado->erroTecnico) {
            echo "  Erro técnico: " . substr((string) $resultado->erroTecnico, 0, 300) . "\n";
        }
    }
} catch (Throwable $e) {
    $relatorio['problemas'][] = 'Exceção na consulta: ' . $e->getMessage();
    echo "  ERRO: {$e->getMessage()}\n";
}

echo "\n";

// 4. Processamento (BuscarDadosController + Apresentacao)
if ($relatorio['api_sucesso']) {
    try {
        $controller = new BuscarDadosController();
        $buscar = $controller->consulta([
            'modulo' => 'completa',
            'campo' => $placa,
            'painel' => true,
        ]);

        echo "BuscarDadosController::consulta('completa'):\n";
        echo "  status: " . ($buscar['status'] ?? 'n/d') . "\n";

        if (($buscar['status'] ?? 0) === 200) {
            $apresentacao = ApresentacaoConsultaCompleta::fromPayload($buscar['dados2'] ?? []);
            $secoes = is_array($apresentacao) ? count($apresentacao['secoes'] ?? []) : 0;
            echo "  Seções apresentação: {$secoes}\n";
            $relatorio['processamento_ok'] = $secoes > 0;

            if ($secoes === 0) {
                $relatorio['problemas'][] = 'Apresentação sem seções após sucesso da API';
            }
        } else {
            $relatorio['problemas'][] = 'Controller retornou status ' . ($buscar['status'] ?? 'n/d');
        }
    } catch (Throwable $e) {
        $relatorio['problemas'][] = 'Erro no controller: ' . $e->getMessage();
    }

    echo "\n";
}

// 5. Histórico e cobrança (usuário não-Master)
try {
    $modulo = Modulo::where('nome', 'completa')->first();
    $user = User::where('role', '!=', 'Master')->first();

    if (! $modulo) {
        $relatorio['problemas'][] = 'Módulo completa não encontrado no banco (rodar seeder)';
    } elseif (! $user) {
        $relatorio['problemas'][] = 'Nenhum usuário não-Master para testar histórico';
    } else {
        $saldoAntes = (float) $user->saldo;
        $countAntes = Historico_consulta::where('modulo', 'completa')
            ->where('consultante_id', $user->id)
            ->count();

        CobrancaConsultaModulo::registrarSucessoPainel(
            $user,
            $modulo,
            1,
            (int) $user->id,
            $user->role
        );

        $user->refresh();
        $saldoDepois = (float) $user->saldo;
        $countDepois = Historico_consulta::where('modulo', 'completa')
            ->where('consultante_id', $user->id)
            ->count();

        $custo = CobrancaConsultaModulo::custoCreditos($modulo);

        echo "Histórico / Cobrança (user #{$user->id}, módulo completa):\n";
        echo "  Custo módulo: {$custo} créditos\n";
        echo "  Saldo antes: {$saldoAntes} | depois: {$saldoDepois}\n";
        echo "  Históricos antes: {$countAntes} | depois: {$countDepois}\n";

        $ultimo = Historico_consulta::where('modulo', 'completa')
            ->where('consultante_id', $user->id)
            ->latest('id')
            ->first();

        $relatorio['historico_ok'] = $countDepois > $countAntes
            && $ultimo
            && $ultimo->status === 'Sucesso'
            && $ultimo->painel_ou_api === 'Painel';

        $relatorio['cobranca_ok'] = $custo === 0
            ? $saldoAntes === $saldoDepois
            : $saldoDepois === $saldoAntes - $custo;

        if (! $relatorio['historico_ok']) {
            $relatorio['problemas'][] = 'Histórico não registrado corretamente';
        }
        if (! $relatorio['cobranca_ok']) {
            $relatorio['problemas'][] = 'Cobrança de saldo inconsistente';
        }
    }
} catch (Throwable $e) {
    $relatorio['problemas'][] = 'Erro histórico/cobrança: ' . $e->getMessage();
    echo "Histórico/Cobrança ERRO: {$e->getMessage()}\n";
}

echo "\n";

// 6. PDF
if ($relatorio['processamento_ok'] && isset($apresentacao)) {
    try {
        $pdf = Pdf::loadView('pdf.consulta-resultado', [
            'titulo' => 'Consulta COMPLETA',
            'campo' => $placa,
            'data' => now()->format('d/m/Y H:i'),
            'usuario' => 'Teste DataCube',
            'texto' => ApresentacaoConsultaCompleta::formatarTexto($apresentacao),
            'secoesVeicular' => $apresentacao['secoes'] ?? [],
            'secoesPublico' => null,
        ]);
        $conteudo = $pdf->output();
        $relatorio['pdf_ok'] = strlen($conteudo) > 500;

        echo "PDF:\n";
        echo "  Gerado: " . ($relatorio['pdf_ok'] ? 'sim' : 'não') . "\n";
        echo "  Tamanho: " . strlen($conteudo) . " bytes\n";

        if (! $relatorio['pdf_ok']) {
            $relatorio['problemas'][] = 'PDF gerado com tamanho insuficiente';
        }
    } catch (Throwable $e) {
        $relatorio['problemas'][] = 'Erro ao gerar PDF: ' . $e->getMessage();
        echo "PDF ERRO: {$e->getMessage()}\n";
    }
}

echo "\n=== RESUMO JSON ===\n";
echo json_encode($relatorio, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

exit(empty($relatorio['problemas']) && $relatorio['api_sucesso'] ? 0 : 1);

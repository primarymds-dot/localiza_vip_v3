<?php

namespace App\Http\Controllers;

use App\Models\Externo\Emails;
use App\Models\Externo\Enderecos;
use App\Models\Externo\Individuos;
use App\Models\Externo\Telefones;
use App\Models\Externo\Veiculo;
use App\Services\DataCube\ComunicacaoVendaDataCubeService;
use App\Services\DataCube\ConsultaCompletaDataCubeService;
use App\Services\DataCube\DadosCadastraisDataCubeService;
use App\Services\DataCube\DebitosRestricoesDataCubeService;
use App\Services\DataCube\LocalizacaoTelefoneDataCubeService;
use App\Services\DataCube\MandadosCnjDataCubeService;
use App\Services\DataCube\ProcessosJudiciaisDataCubeService;
use App\Services\DataCube\ProtestosDataCubeService;
use App\Services\DataCube\ScoreDataCubeService;
use App\Services\DataCube\SituacaoCnpjDataCubeService;
use App\Services\DataCube\SituacaoCpfDataCubeService;
use App\Services\DataCube\VinculosEmpresariaisDataCubeService;
use App\Services\Publico\ConsultaCepViaCepService;
use App\Services\Publico\ConsultaCnpjBrasilApiService;
use App\Services\Publico\ConsultaIpApiService;
use App\Services\Veiculo\ConsultaVeiculoPorChassiService;
use App\Services\Veiculo\ConsultaVeiculoPorPlacaService;
use App\Services\Veiculo\ConsultaVeiculoPorRenavamService;
use App\Support\ApresentacaoComunicacaoVenda;
use App\Support\ApresentacaoConsultaCompleta;
use App\Support\ApresentacaoConsultaPublica;
use App\Support\ApresentacaoDebitosRestricoes;
use App\Support\ApresentacaoResultadoVeicular;
use App\Support\ConsultaVeiculoLocal;
use App\Support\ApresentacaoDataCube;
use App\Support\ApresentacaoModulosVeicularesExpandidos;
use App\Support\ConsultaPublicaValidacao;
use App\Support\ModulosDataCube;
use App\Support\ModulosVeiculares;
use App\Support\RoteadorConsultaVeicularExpandida;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BuscarDadosController extends Controller
{
    private const POR_PAGINA_NOME = 10;

    public function consulta(array $campos): array
    {
        $modulo = $this->normalizarModulo((string) ($campos['modulo'] ?? ''));
        $campo = isset($campos['campo']) ? trim((string) $campos['campo']) : '';
        $pagina = max(1, (int) ($campos['pagina'] ?? 1));

        if (! in_array($modulo, ModulosController::moduloConsulta(), true)) {
            return $this->erro('Módulo de consulta inválido');
        }

        if ($campo === '') {
            return $this->erro('Dados não encontrado');
        }

        $painel = ! empty($campos['painel']);

        if ($painel && ApresentacaoConsultaPublica::ehModuloPublicoPainel($modulo)) {
            return $this->consultaPublicaPainel($modulo, $campo);
        }

        if ($modulo === 'cnpj') {
            return $this->erro('Módulo ainda não configurado na base (tabela / campos).');
        }

        if ($modulo === 'chassi') {
            return $this->consultaChassi($modulo, $campo);
        }

        if ($modulo === 'placa') {
            return $this->consultaVeicular($modulo, $campo);
        }

        if ($modulo === 'renavam') {
            return $this->consultaRenavam($modulo, $campo);
        }

        if ($modulo === 'completa') {
            return $this->consultaCompleta($modulo, $campo);
        }

        if ($modulo === 'debitos_restricoes') {
            return $this->consultaDebitosRestricoes($modulo, $campo);
        }

        if ($modulo === 'comunicacao_venda') {
            return $this->consultaComunicacaoVenda($modulo, $campo);
        }

        if (ApresentacaoModulosVeicularesExpandidos::ehModulo($modulo)) {
            return $this->consultaModuloVeicularExpandido($modulo, $campo);
        }

        if (ModulosVeiculares::ehModulo($modulo)) {
            return $this->consultaModuloVeicular($modulo, $campo);
        }

        if (ModulosDataCube::ehModulo($modulo)) {
            return $this->consultaModuloDataCube($modulo, $campo);
        }

        $resolvido = $this->resolverCpfs($modulo, $campo, $pagina);

        if ($resolvido['cpfs'] === []) {
            return $this->erro('Dados não encontrado');
        }

        $resultados = [];
        foreach ($resolvido['cpfs'] as $cpf) {
            $resultados[] = $this->montarResultadoPorCpf($cpf);
        }

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'resultados' => $resultados,
        ];

        if (isset($resolvido['paginacao'])) {
            $payload['paginacao'] = $resolvido['paginacao'];
        }

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $this->formatarTexto($payload),
            'dados2' => $payload,
        ];
    }

    private function normalizarModulo(string $modulo): string
    {
        $m = Str::lower(trim($modulo));

        return match ($m) {
            'veicular' => 'placa',
            default => $m,
        };
    }

    /**
     * @return array{cpfs: array<int, string>, paginacao?: array{pagina: int, por_pagina: int, total: int}}
     */
    private function resolverCpfs(string $modulo, string $campo, int $pagina): array
    {
        return match ($modulo) {
            'cpf' => $this->cpfsPorCpf($campo),
            'rg' => $this->cpfsColuna(Individuos::class, 'rg', $campo, false),
            'nome' => $this->cpfsPorNome($campo, $pagina),
            'pais' => $this->cpfsColuna(Individuos::class, 'nacionalidade', $campo, true),
            'telefone' => $this->cpfsPorTelefone($campo),
            'cep' => $this->cpfsPorCep($campo),
            'email' => $this->cpfsPorEmail($campo),
            'cnh' => $this->cpfsColuna(Individuos::class, 'cnh', $campo, false),
            default => ['cpfs' => []],
        };
    }

    /**
     * @return array{cpfs: array<int, string>}
     */
    private function cpfsPorCpf(string $campo): array
    {
        $dig = $this->apenasDigitos($campo);
        if (strlen($dig) !== 11) {
            return ['cpfs' => []];
        }

        $existe = Individuos::query()->where('cpf', $dig)->exists()
            || Telefones::query()->where('cpf', $dig)->exists()
            || Emails::query()->where('cpf', $dig)->exists()
            || Enderecos::query()->where('cpf', $dig)->exists();

        return ['cpfs' => $existe ? [$dig] : []];
    }

    /**
     * @return array{cpfs: array<int, string>}
     */
    private function cpfsPorTelefone(string $campo): array
    {
        $dig = $this->apenasDigitos($campo);
        if ($dig === '' || strlen($dig) < 8) {
            return ['cpfs' => []];
        }

        $cpfs = Telefones::query()
            ->where(function ($q) use ($dig, $campo) {
                $q->where('telefone', 'like', '%' . $dig . '%')
                    ->orWhere('telefone', 'like', '%' . trim($campo) . '%');
            })
            ->distinct()
            ->pluck('cpf')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return ['cpfs' => $cpfs];
    }

    /**
     * @return array{cpfs: array<int, string>}
     */
    private function cpfsPorCep(string $campo): array
    {
        $dig = $this->apenasDigitos($campo);
        if (strlen($dig) !== 8) {
            return ['cpfs' => []];
        }

        $cpfs = Enderecos::query()
            ->where(function ($q) use ($dig) {
                $q->where('cep', 'like', '%' . $dig . '%')
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(cep, '-', ''), ' ', ''), '.', '') = ?", [$dig]);
            })
            ->distinct()
            ->pluck('cpf')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return ['cpfs' => $cpfs];
    }

    /**
     * @return array{cpfs: array<int, string>}
     */
    private function cpfsPorEmail(string $campo): array
    {
        $email = mb_strtolower(trim($campo));
        if ($email === '' || ! str_contains($email, '@')) {
            return ['cpfs' => []];
        }

        $cpfs = Emails::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->distinct()
            ->pluck('cpf')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return ['cpfs' => $cpfs];
    }

    /**
     * @return array{cpfs: array<int, string>, paginacao: array{pagina: int, por_pagina: int, total: int}}
     */
    private function cpfsPorNome(string $termo, int $pagina): array
    {
        $termo = trim($termo);
        if (mb_strlen($termo) < 3) {
            return [
                'cpfs' => [],
                'paginacao' => [
                    'pagina' => $pagina,
                    'por_pagina' => self::POR_PAGINA_NOME,
                    'total' => 0,
                ],
            ];
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $termo) . '%';
        $base = Individuos::query()->where('nome', 'like', $like);

        $total = (int) DB::connection('dados_externo')
            ->table('individuos')
            ->where('nome', 'like', $like)
            ->selectRaw('count(distinct cpf) as c')
            ->value('c');

        $cpfs = (clone $base)
            ->select('cpf')
            ->groupBy('cpf')
            ->orderBy('cpf')
            ->forPage($pagina, self::POR_PAGINA_NOME)
            ->pluck('cpf')
            ->values()
            ->all();

        return [
            'cpfs' => $cpfs,
            'paginacao' => [
                'pagina' => $pagina,
                'por_pagina' => self::POR_PAGINA_NOME,
                'total' => $total,
            ],
        ];
    }

    /**
     * @return array{cpfs: array<int, string>}
     */
    private function cpfsColuna(string $model, string $coluna, string $valor, bool $like): array
    {
        $q = $model::query();
        if ($like) {
            if (trim($valor) === '') {
                return ['cpfs' => []];
            }
            $safe = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $valor) . '%';
            $q->where($coluna, 'like', $safe);
        } else {
            $q->where($coluna, $valor);
        }

        if ($model === Individuos::class) {
            $cpfs = $q->pluck('cpf')->filter()->unique()->values()->all();
        } else {
            $cpfs = $q->pluck('cpf')->filter()->unique()->values()->all();
        }

        return ['cpfs' => $cpfs];
    }

    private function montarResultadoPorCpf(string $cpf): array
    {
        $individuo = Individuos::query()->where('cpf', $cpf)->first();

        return [
            'cpf' => $cpf,
            'individuo' => $individuo ? $individuo->toArray() : null,
            'telefones' => Telefones::query()->where('cpf', $cpf)->get()->toArray(),
            'emails' => Emails::query()->where('cpf', $cpf)->get()->toArray(),
            'enderecos' => Enderecos::query()->where('cpf', $cpf)->get()->toArray(),
        ];
    }

    private function consultaChassi(string $modulo, string $campo): array
    {
        $veiculo = app(ConsultaVeiculoPorChassiService::class)->buscar($campo);

        return $this->montarRespostaVeiculo($modulo, $campo, $veiculo);
    }

    private function consultaVeicular(string $modulo, string $campo): array
    {
        $veiculo = app(ConsultaVeiculoPorPlacaService::class)->buscar($campo);

        return $this->montarRespostaVeiculo($modulo, $campo, $veiculo);
    }

    private function consultaRenavam(string $modulo, string $campo): array
    {
        $veiculo = app(ConsultaVeiculoPorRenavamService::class)->buscar($campo);

        return $this->montarRespostaVeiculo($modulo, $campo, $veiculo);
    }

    private function consultaCompleta(string $modulo, string $campo): array
    {
        $resultado = app(ConsultaCompletaDataCubeService::class)->buscarPorPlaca($campo);

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('datacube.consulta_completa.falha_painel', [
                'modulo' => $modulo,
                'campo' => $campo,
                'mensagem' => $resultado->mensagem,
                'erro_tecnico' => $resultado->erroTecnico,
                'http_status' => $resultado->httpStatus,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $dados = $resultado->dados ?? [];

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => 'consulta_completa',
            'placa' => $dados['placa'] ?? $campo,
            'request_uid' => $dados['request_uid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ];

        $apresentacao = ApresentacaoConsultaCompleta::fromPayload($payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoConsultaCompleta::formatarTexto($apresentacao)
                : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'dados2' => $payload,
        ];
    }

    private function consultaDebitosRestricoes(string $modulo, string $campo): array
    {
        $resultado = app(DebitosRestricoesDataCubeService::class)->buscarPorPlaca($campo);

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('datacube.debitos_restricoes.falha_painel', [
                'modulo' => $modulo,
                'campo' => $campo,
                'mensagem' => $resultado->mensagem,
                'erro_tecnico' => $resultado->erroTecnico,
                'http_status' => $resultado->httpStatus,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $dados = $resultado->dados ?? [];

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => 'debitos_restricoes',
            'placa' => $dados['placa'] ?? $campo,
            'request_uid' => $dados['request_uid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ];

        $apresentacao = ApresentacaoDebitosRestricoes::fromPayload($payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoDebitosRestricoes::formatarTexto($apresentacao)
                : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'dados2' => $payload,
        ];
    }

    private function consultaComunicacaoVenda(string $modulo, string $campo): array
    {
        $resultado = app(ComunicacaoVendaDataCubeService::class)->buscarPorPlaca($campo);

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('datacube.comunicacao_venda.falha_painel', [
                'modulo' => $modulo,
                'campo' => $campo,
                'mensagem' => $resultado->mensagem,
                'erro_tecnico' => $resultado->erroTecnico,
                'http_status' => $resultado->httpStatus,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $dados = $resultado->dados ?? [];

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => 'comunicacao_venda',
            'placa' => $dados['placa'] ?? $campo,
            'request_uid' => $dados['request_uid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ];

        $apresentacao = ApresentacaoComunicacaoVenda::fromPayload($payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoComunicacaoVenda::formatarTexto($apresentacao)
                : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'dados2' => $payload,
        ];
    }

    private function consultaModuloVeicularExpandido(string $modulo, string $campo): array
    {
        $resultado = RoteadorConsultaVeicularExpandida::executar($modulo, $campo);

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('datacube.modulo_expandido.falha_painel', [
                'modulo' => $modulo,
                'campo' => $campo,
                'mensagem' => $resultado->mensagem,
                'erro_tecnico' => $resultado->erroTecnico,
                'http_status' => $resultado->httpStatus,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $dados = $resultado->dados ?? [];

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => $modulo,
            'placa' => $dados['placa'] ?? null,
            'request_uid' => $dados['request_uid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ];

        $apresentacao = ApresentacaoModulosVeicularesExpandidos::fromPayload($modulo, $payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoModulosVeicularesExpandidos::formatarTexto($modulo, $apresentacao)
                : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'dados2' => $payload,
        ];
    }

    private function consultaModuloVeicular(string $modulo, string $campo): array
    {
        return $this->erro(ModulosVeiculares::mensagemIndisponivel());
    }

    private function consultaModuloDataCube(string $modulo, string $campo): array
    {
        $resultado = match ($modulo) {
            'dados_cadastrais' => app(DadosCadastraisDataCubeService::class)->buscar($campo),
            'vinculos_empresariais' => app(VinculosEmpresariaisDataCubeService::class)->buscar($campo),
            'situacao_cpf' => app(SituacaoCpfDataCubeService::class)->buscar($campo),
            'situacao_cnpj' => app(SituacaoCnpjDataCubeService::class)->buscar($campo),
            'localizacao_telefone' => app(LocalizacaoTelefoneDataCubeService::class)->buscar($campo),
            'score' => app(ScoreDataCubeService::class)->buscar($campo),
            'protestos' => app(ProtestosDataCubeService::class)->buscar($campo),
            'processos_judiciais' => app(ProcessosJudiciaisDataCubeService::class)->buscar($campo),
            'mandados_cnj' => app(MandadosCnjDataCubeService::class)->buscar($campo),
            default => null,
        };

        if ($resultado === null) {
            return $this->erro('Módulo de consulta DataCube inválido.');
        }

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('datacube.modulo.falha', [
                'modulo' => $modulo,
                'campo' => $campo,
                'mensagem' => $resultado->mensagem,
                'erro_tecnico' => $resultado->erroTecnico,
                'http_status' => $resultado->httpStatus,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $dados = $resultado->dados ?? [];

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => 'datacube',
            'request_uid' => $dados['request_uid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ];

        $apresentacao = ApresentacaoDataCube::fromPayload($payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoDataCube::formatarTexto($apresentacao)
                : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'dados2' => $payload,
        ];
    }

    private function montarRespostaVeiculo(string $modulo, string $campo, ?Veiculo $veiculo): array
    {
        if ($veiculo === null) {
            return $this->erro(ConsultaVeiculoLocal::MENSAGEM_NAO_ENCONTRADO);
        }

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'resultados' => [$veiculo->toArray()],
        ];

        $apresentacao = ApresentacaoResultadoVeicular::fromPayload($payload);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => $apresentacao
                ? ApresentacaoResultadoVeicular::formatarTexto($apresentacao)
                : $this->formatarTexto($payload),
            'dados2' => $payload,
        ];
    }

    private function formatarTexto(array $payload): string
    {
        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ) ?: '';
    }

    private function apenasDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }

    private function consultaPublicaPainel(string $modulo, string $campo): array
    {
        $erroValidacao = ConsultaPublicaValidacao::validar($modulo, $campo);

        if ($erroValidacao !== null) {
            Log::channel('single')->warning('consulta_publica.validacao', [
                'modulo' => $modulo,
                'mensagem' => $erroValidacao,
            ]);

            return $this->erro($erroValidacao);
        }

        $resultado = match ($modulo) {
            'cep' => app(ConsultaCepViaCepService::class)->buscar($campo),
            'cnpj' => app(ConsultaCnpjBrasilApiService::class)->buscar($campo),
            'ip' => app(ConsultaIpApiService::class)->buscar($campo),
            default => null,
        };

        if ($resultado === null) {
            return $this->erro('Módulo de consulta pública inválido.');
        }

        if (! $resultado->sucesso) {
            Log::channel('single')->warning('consulta_publica.falha', [
                'modulo' => $modulo,
                'mensagem' => $resultado->mensagem,
                'http_status' => $resultado->httpStatus,
                'erro_tecnico' => $resultado->erroTecnico,
            ]);

            return $this->erro($resultado->mensagem);
        }

        $raw = $resultado->dados ?? [];

        $dados = match ($modulo) {
            'cep' => ApresentacaoConsultaPublica::normalizarCep($raw),
            'cnpj' => ApresentacaoConsultaPublica::normalizarCnpj($raw),
            'ip' => ApresentacaoConsultaPublica::normalizarIp($raw),
            default => [],
        };

        if ($dados === []) {
            Log::channel('single')->error('consulta_publica.normalizacao_vazia', [
                'modulo' => $modulo,
                'raw_keys' => array_keys($raw),
            ]);

            return $this->erro('A API respondeu, mas não foi possível exibir os dados retornados.');
        }

        $payload = [
            'modulo' => $modulo,
            'campo' => $campo,
            'tipo' => 'publico',
            'dados' => $dados,
            'raw' => $raw,
        ];

        Log::channel('single')->info('consulta_publica.sucesso', [
            'modulo' => $modulo,
            'campos_exibidos' => array_keys($dados),
        ]);

        return [
            'status' => 200,
            'mensagem' => 'Sucesso',
            'dados' => ApresentacaoConsultaPublica::formatarTexto($modulo, $dados),
            'dados2' => $payload,
        ];
    }

    private function erro(string $mensagem): array
    {
        return [
            'status' => 400,
            'mensagem' => $mensagem,
            'dados' => '',
            'dados2' => null,
        ];
    }
}

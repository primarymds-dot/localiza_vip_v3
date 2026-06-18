<?php

namespace App\Livewire\Consulta;

use App\Http\Controllers\BuscarDadosController;
use App\Models\Modulo;
use App\Models\User;
use App\Support\ApresentacaoComunicacaoVenda;
use App\Support\ApresentacaoConsultaCompleta;
use App\Support\ApresentacaoDebitosRestricoes;
use App\Support\ApresentacaoConsultaPublica;
use App\Support\ApresentacaoDataCube;
use App\Support\ApresentacaoResultadoVeicular;
use App\Support\AcessoModuloPlano;
use App\Support\CobrancaConsultaModulo;
use App\Support\ConsultaPublicaValidacao;
use App\Support\LimiteConsultaModulo;
use App\Support\LimiteConsultaPlano;
use App\Support\ApresentacaoModulosVeicularesExpandidos;
use App\Support\ModulosDataCube;
use App\Support\ModulosVeiculares;
use InvalidArgumentException;
use Barryvdh\DomPDF\Facade\Pdf;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Illuminate\Http\Response;

class Consulta extends Component
{

    use LivewireAlert;

    public $active = 'Consulta';
    public $search;
    public $campo;
    public $modulo;
    public $resultado;
    public $resultadoPublico;
    public $resultadoVeicular;
    public $resultadoConsultaCompleta;
    public $resultadoDebitosRestricoes;
    public $resultadoComunicacaoVenda;
    public $resultadoModuloExpandido;
    public $rule;
    public $user;
    public $vendedor_id;
    public $consultante_id;
    public $tipoCpf = null;
    public $filho = null;
    public $mae = null;
    public $resumoLimites = [];

    public $resumoLimitePlano = [];

    public $resumoCobranca = [];

    public function copiar()
    {
        $this->js('copiarJs()');
        $this->alert('success', 'Copiado com Sucesso', ['position' => 'center']);
    }

    public function downloadTxtFile()
    {
        // Gere o conteúdo do arquivo .txt
        $content = $this->resultado;

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, 'dados_' . uniqid() . '.txt');
    }

    public function downloadPdfFile()
    {
        if (! $this->resultado) {
            return;
        }

        $moduloNome = $this->modulo->nome ?? 'consulta';
        $secoesPublico = null;
        $secoesVeicular = null;

        if (is_array($this->resultadoModuloExpandido) && ! empty($this->resultadoModuloExpandido['secoes'])) {
            $secoesVeicular = $this->resultadoModuloExpandido['secoes'];
        } elseif (is_array($this->resultadoComunicacaoVenda) && ! empty($this->resultadoComunicacaoVenda['secoes'])) {
            $secoesVeicular = $this->resultadoComunicacaoVenda['secoes'];
        } elseif (is_array($this->resultadoDebitosRestricoes) && ! empty($this->resultadoDebitosRestricoes['secoes'])) {
            $secoesVeicular = $this->resultadoDebitosRestricoes['secoes'];
        } elseif (is_array($this->resultadoConsultaCompleta) && ! empty($this->resultadoConsultaCompleta['secoes'])) {
            $secoesVeicular = $this->resultadoConsultaCompleta['secoes'];
        } elseif (is_array($this->resultadoVeicular) && ! empty($this->resultadoVeicular['secoes'])) {
            $secoesVeicular = $this->resultadoVeicular['secoes'];
        } elseif (is_array($this->resultadoPublico) && ! empty($this->resultadoPublico['dados'])) {
            $secoesPublico = ApresentacaoConsultaPublica::secoesParaPdf(
                (string) ($this->resultadoPublico['modulo'] ?? $moduloNome),
                $this->resultadoPublico['dados']
            );
        }

        $pdf = Pdf::loadView('pdf.consulta-resultado', [
            'titulo' => 'Consulta ' . strtoupper($moduloNome),
            'campo' => $this->campo,
            'data' => now()->format('d/m/Y H:i'),
            'usuario' => auth()->user()->nome ?? auth()->user()->email,
            'texto' => $this->resultado,
            'secoesVeicular' => $secoesVeicular,
            'secoesPublico' => $secoesPublico,
        ])->setPaper('a4');

        $nomeArquivo = 'consulta_' . $moduloNome . '_' . date('Ymd_His') . '.pdf';

        return response()->streamDownload(
            fn () => print($pdf->output()),
            $nomeArquivo
        );
    }

    public function mount($modulo)
    {
        $this->modulo = Modulo::where('nome', $modulo)->first();

        if (!$this->modulo) {
            return redirect()->route('home');
        }

        if ($this->modulo->estaEmManutencao()) {
            $this->alert('info', ModulosVeiculares::mensagemManutencao(), ['position' => 'center']);

            return redirect()->route('home');
        }

        $this->rule = auth()->user()->roles->first()?->name ?? 'Master';

        $this->user = User::find(auth()->user()->id);

        if ($this->rule !== 'Master') {
            $erroAcesso = AcessoModuloPlano::verificar($this->user, $this->modulo, $this->rule);

            if ($erroAcesso !== null) {
                $this->alert('info', $erroAcesso, ['position' => 'center']);

                return redirect()->route('home');
            }
        }

        if ($this->rule == 'Cliente') {

            $this->consultante_id = auth()->user()->id;
            $this->vendedor_id = auth()->user()->vendedor_id;

        } else {

            $this->consultante_id = auth()->user()->id;
            $this->vendedor_id = auth()->user()->id;

        }

        $this->atualizarResumoLimites();
        $this->atualizarResumoLimitePlano();
        $this->atualizarResumoCobranca();
    }

    private function atualizarResumoLimites(): void
    {
        if ($this->rule === 'Master' || ! $this->modulo) {
            $this->resumoLimites = [];

            return;
        }

        $this->resumoLimites = LimiteConsultaModulo::resumoUso($this->modulo, (int) $this->consultante_id);
    }

    private function atualizarResumoLimitePlano(): void
    {
        if ($this->rule === 'Master' || ! $this->user) {
            $this->resumoLimitePlano = [];

            return;
        }

        $this->resumoLimitePlano = LimiteConsultaPlano::resumoUso($this->user, $this->rule);
    }

    private function atualizarResumoCobranca(): void
    {
        if (! $this->modulo) {
            $this->resumoCobranca = [];

            return;
        }

        $this->user?->refresh();

        $this->resumoCobranca = CobrancaConsultaModulo::resumo(
            $this->modulo,
            $this->user,
            $this->rule
        );
    }

    public function buscar()
    {
        $this->modulo->refresh();

        if ($this->modulo->estaEmManutencao()) {
            $this->alert(
                'info',
                ModulosVeiculares::mensagemManutencao(),
                ['position' => 'center']
            );

            return;
        }

        if ($this->rule != 'Master') {
            $erroAcesso = AcessoModuloPlano::verificar($this->user, $this->modulo, $this->rule);

            if ($erroAcesso !== null) {
                $this->alert('info', $erroAcesso, ['position' => 'center']);

                return;
            }

            $erroLimitePlano = LimiteConsultaPlano::verificar(
                $this->user,
                $this->modulo,
                $this->rule
            );

            if ($erroLimitePlano !== null) {
                $this->alert('info', $erroLimitePlano, ['position' => 'center']);

                return;
            }

            $erroLimite = LimiteConsultaModulo::verificar(
                $this->modulo,
                (int) $this->consultante_id,
                $this->rule
            );

            if ($erroLimite !== null) {
                $this->alert('info', $erroLimite, ['position' => 'center']);

                return;
            }

            $this->user->refresh();

            $erroSaldo = CobrancaConsultaModulo::verificarSaldo($this->user, $this->modulo, $this->rule);

            if ($erroSaldo !== null) {
                $this->alert('info', $erroSaldo, ['position' => 'center']);

                return;
            }
        }

        $this->resultado = '';
        $this->resultadoPublico = null;
        $this->resultadoVeicular = null;
        $this->resultadoConsultaCompleta = null;
        $this->resultadoDebitosRestricoes = null;
        $this->resultadoComunicacaoVenda = null;
        $this->resultadoModuloExpandido = null;

        $this->validate([
            'campo' => $this->regrasCampoModulo(),
        ]);

        if (ApresentacaoConsultaPublica::ehModuloPublicoPainel($this->modulo->nome)) {
            $erroPublico = ConsultaPublicaValidacao::validar($this->modulo->nome, (string) $this->campo);

            if ($erroPublico !== null) {
                $this->alert('info', $erroPublico, ['position' => 'center']);

                return;
            }
        }

        $campos = [
            'modulo' => $this->modulo->nome,
            'campo' => $this->campo,
            'painel' => true,
        ];

        if (
            ApresentacaoConsultaCompleta::ehModulo($this->modulo->nome)
            || ApresentacaoDebitosRestricoes::ehModulo($this->modulo->nome)
            || ApresentacaoComunicacaoVenda::ehModulo($this->modulo->nome)
            || ApresentacaoModulosVeicularesExpandidos::ehModulo($this->modulo->nome)
            || ModulosDataCube::ehModulo($this->modulo->nome)
        ) {
            $timeout = (int) config('services.datacube.timeout', 120);
            @set_time_limit($timeout + 30);
        }

        try {
            $buscar = (new BuscarDadosController)->consulta($campos);
        } catch (\Throwable $e) {
            if ($this->rule != 'Master') {
                CobrancaConsultaModulo::registrarFalhaPainel(
                    (int) $this->vendedor_id,
                    (int) $this->consultante_id,
                    $this->modulo,
                    CobrancaConsultaModulo::mensagemFalha([], $e),
                    $this->rule
                );
            }

            $this->alert('info', CobrancaConsultaModulo::mensagemFalha([], $e), ['position' => 'center']);

            return;
        }

        if (! CobrancaConsultaModulo::respostaComDadosValidos($buscar)) {
            $mensagem = CobrancaConsultaModulo::mensagemFalha($buscar);

            if ($this->rule != 'Master') {
                CobrancaConsultaModulo::registrarFalhaPainel(
                    (int) $this->vendedor_id,
                    (int) $this->consultante_id,
                    $this->modulo,
                    $mensagem,
                    $this->rule
                );
            }

            $this->alert('info', $mensagem, ['position' => 'center']);

            return;
        }

        $this->resultado = $buscar['dados'];

        if (
            ApresentacaoModulosVeicularesExpandidos::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $expandido = ApresentacaoModulosVeicularesExpandidos::fromPayload(
                $this->modulo->nome,
                $buscar['dados2']
            );

            if ($expandido !== null) {
                $this->resultadoModuloExpandido = $expandido;
                $this->resultado = ApresentacaoModulosVeicularesExpandidos::formatarTexto(
                    $this->modulo->nome,
                    $expandido
                );
            }
        } elseif (
            ApresentacaoComunicacaoVenda::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $comunicacaoVenda = ApresentacaoComunicacaoVenda::fromPayload($buscar['dados2']);

            if ($comunicacaoVenda !== null) {
                $this->resultadoComunicacaoVenda = $comunicacaoVenda;
                $this->resultado = ApresentacaoComunicacaoVenda::formatarTexto($comunicacaoVenda);
            }
        } elseif (
            ApresentacaoDebitosRestricoes::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $debitos = ApresentacaoDebitosRestricoes::fromPayload($buscar['dados2']);

            if ($debitos !== null) {
                $this->resultadoDebitosRestricoes = $debitos;
                $this->resultado = ApresentacaoDebitosRestricoes::formatarTexto($debitos);
            }
        } elseif (
            ApresentacaoConsultaCompleta::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $completa = ApresentacaoConsultaCompleta::fromPayload($buscar['dados2']);

            if ($completa !== null) {
                $this->resultadoConsultaCompleta = $completa;
                $this->resultado = ApresentacaoConsultaCompleta::formatarTexto($completa);
            }
        } elseif (
            ApresentacaoResultadoVeicular::ehModuloVeicular($this->modulo->nome)
            && ! ApresentacaoConsultaCompleta::ehModulo($this->modulo->nome)
            && ! ApresentacaoDebitosRestricoes::ehModulo($this->modulo->nome)
            && ! ApresentacaoComunicacaoVenda::ehModulo($this->modulo->nome)
            && ! ApresentacaoModulosVeicularesExpandidos::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $veicular = ApresentacaoResultadoVeicular::fromPayload($buscar['dados2']);

            if ($veicular !== null) {
                $this->resultadoVeicular = $veicular;
                $this->resultado = ApresentacaoResultadoVeicular::formatarTexto($veicular);
            }
        } elseif (
            ApresentacaoDataCube::ehModulo($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $datacube = ApresentacaoDataCube::fromPayload($buscar['dados2']);

            if ($datacube !== null) {
                $this->resultado = ApresentacaoDataCube::formatarTexto($datacube);
            }
        } elseif (
            ApresentacaoConsultaPublica::ehModuloPublicoPainel($this->modulo->nome)
            && is_array($buscar['dados2'] ?? null)
        ) {
            $publico = ApresentacaoConsultaPublica::fromPayload($buscar['dados2']);

            if ($publico !== null) {
                $this->resultadoPublico = $publico;
                $this->resultado = ApresentacaoConsultaPublica::formatarTexto(
                    $publico['modulo'],
                    $publico['dados']
                );
            }
        }

        if ($this->rule != 'Master') {
            try {
                CobrancaConsultaModulo::registrarSucessoPainel(
                    $this->user,
                    $this->modulo,
                    (int) $this->vendedor_id,
                    (int) $this->consultante_id,
                    $this->rule
                );
            } catch (InvalidArgumentException $e) {
                $this->resultado = '';
                $this->resultadoPublico = null;
                $this->resultadoVeicular = null;
                $this->resultadoConsultaCompleta = null;
                $this->resultadoDebitosRestricoes = null;
                $this->resultadoComunicacaoVenda = null;
                $this->resultadoModuloExpandido = null;
                $this->alert('info', $e->getMessage(), ['position' => 'center']);

                return;
            }
        }

        $this->atualizarResumoLimites();
        $this->atualizarResumoLimitePlano();
        $this->atualizarResumoCobranca();
    }

    public function render()
    {
        return view('livewire.consulta.consulta');
    }

    /**
     * @return array<int, string>
     */
    private function regrasCampoModulo(): array
    {
        $modulo = strtolower(trim((string) ($this->modulo->nome ?? '')));

        return match ($modulo) {
            'cep' => ['required', 'string', 'min:8', 'max:12'],
            'cnpj' => ['required', 'string', 'min:14', 'max:20'],
            'ip' => ['required', 'string', 'max:45'],
            'renavam' => ['required', 'string', 'min:9', 'max:15'],
            'completa', 'placa', 'debitos_restricoes', 'comunicacao_venda', 'gravame_completo', 'historico_proprietarios_avancado', 'leilao_avancado', 'debitos_estaduais' => ['required', 'string', 'min:7', 'max:8'],
            'decodificacao_atpve' => ['required', 'string', 'min:100'],
            'registro_comunicacao_venda' => ['required', 'string', 'min:20'],
            'cancelamento_comunicacao_venda' => ['required', 'string', 'min:10', 'max:250'],
            'situacao_cnpj' => ['required', 'string', 'min:14', 'max:20'],
            'localizacao_telefone' => ['required', 'string', 'min:10', 'max:20'],
            'dados_cadastrais', 'vinculos_empresariais', 'mandados_cnj' => ['required', 'string', 'min:11', 'max:20'],
            'situacao_cpf' => ['required', 'string', 'min:11', 'max:30'],
            'score', 'protestos', 'processos_judiciais' => ['required', 'string', 'min:11', 'max:20'],
            default => ['required', 'string', 'min:3', 'max:250'],
        };
    }
}

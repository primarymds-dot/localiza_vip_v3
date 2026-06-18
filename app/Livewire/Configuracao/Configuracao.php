<?php

namespace App\Livewire\Configuracao;

use App\Http\Controllers\NotificacaoGlobalController;
use App\Livewire\Traits\RulesConfiguracaoTrait;
use App\Models\Configuracao as ModelsConfiguracao;
use App\Models\NotificacaoGlobal;
use App\Support\ConfiguracaoDepuracao;
use App\Support\LogoConfiguracao;
use App\Support\NotificacaoGlobalDepuracao;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\WithPagination;

class Configuracao extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesConfiguracaoTrait;

    public $active = 'Configuração';
    public ?int $configuracaoId = null;
    public $configuracao = [];
    public $notificacao = [];
    public $imgInput;

    public function mount(){
        $model = ModelsConfiguracao::current();
        $this->configuracaoId = $model->id;
        $this->configuracao = $model->toArray();

        if (blank($this->configuracao['tipo_recebimento'] ?? null)) {
            $this->configuracao['tipo_recebimento'] = 'Manual';
        }

        $registro = NotificacaoGlobal::current();
        $this->notificacao = [
            'ativo' => NotificacaoGlobal::normalizarBooleano($registro->ativo),
            'titulo' => $registro->titulo ?? '',
            'conteudo' => $registro->conteudo ?? '',
            'cor' => $registro->cor ?? 'warning',
            'publico_alvo' => NotificacaoGlobal::normalizarPublicoAlvo($registro->publico_alvo),
        ];
    }

    public function update(){
        ConfiguracaoDepuracao::registrarInicio(
            $this->configuracao,
            $this->notificacao,
            $this->resolverModel()
        );

        try {
            $this->rulesUpdate();
            ConfiguracaoDepuracao::registrarValidacaoOk();
        } catch (ValidationException $e) {
            ConfiguracaoDepuracao::registrarValidacaoFalha($e->errors());
            ConfiguracaoDepuracao::registrarFim(false, 'Validação da configuração rejeitou o envio');

            throw $e;
        }

        try {
            $model = $this->resolverModel();

            if ($this->imgInput) {
                ConfiguracaoDepuracao::registrarUploadLogoInicio(
                    $this->imgInput->getClientOriginalName(),
                    LogoConfiguracao::diagnosticoAmbiente()
                );

                $this->configuracao['logo'] = LogoConfiguracao::salvar(
                    $this->imgInput,
                    $model->logo
                );

                LogoConfiguracao::gerarIconesPwa($this->imgInput);
                $this->reset('imgInput');
            }

            $dadosConfiguracao = collect($this->configuracao)
                ->only((new ModelsConfiguracao)->getFillable())
                ->all();

            ConfiguracaoDepuracao::registrarAntesUpdateModel($model, $dadosConfiguracao);

            $model->fill($dadosConfiguracao);
            $dirty = $model->getDirty();
            $model->save();

            ConfiguracaoDepuracao::registrarDepoisUpdateModel($model, $dirty, $model->wasChanged());

            $this->configuracao = $model->fresh()->toArray();

            LogoConfiguracao::gerarManifest($model->fresh());

            $payloadNotificacao = $this->notificacao;
            $payloadNotificacao['ativo'] = NotificacaoGlobal::normalizarBooleano(
                $payloadNotificacao['ativo'] ?? false
            );

            NotificacaoGlobalDepuracao::registrarSalvamentoFormulario($payloadNotificacao);

            try {
                $salvo = (new NotificacaoGlobalController)->salvar($payloadNotificacao);

                $this->notificacao['ativo'] = (bool) $salvo->ativo;
                $this->notificacao['titulo'] = $salvo->titulo ?? '';
                $this->notificacao['conteudo'] = $salvo->conteudo ?? '';
                $this->notificacao['cor'] = $salvo->cor ?? 'warning';
                $this->notificacao['publico_alvo'] = NotificacaoGlobal::normalizarPublicoAlvo($salvo->publico_alvo);
            } catch (ValidationException $e) {
                foreach ($e->errors() as $campo => $mensagens) {
                    foreach ($mensagens as $mensagem) {
                        $this->addError('notificacao.' . $campo, $mensagem);
                    }
                }

                ConfiguracaoDepuracao::registrarFim(false, 'Validação da Notificação Global rejeitou o envio');
                $this->alert('error', 'Verifique os campos da Notificação Global.', ['position' => 'center']);

                return;
            }

            ConfiguracaoDepuracao::registrarFim(true, 'Configuração e Notificação Global salvas');
            $this->alert('success', 'Atualizado com Sucesso');
        } catch (Throwable $e) {
            ConfiguracaoDepuracao::registrarErro($e->getMessage(), [
                'classe' => $e::class,
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
                'trace_resumo' => collect($e->getTrace())->take(5)->map(
                    fn (array $frame) => ($frame['file'] ?? '?') . ':' . ($frame['line'] ?? '?')
                )->all(),
                'ambiente_storage' => LogoConfiguracao::diagnosticoAmbiente(),
                'logo_enviada' => (bool) $this->imgInput,
                'nome_arquivo_enviado' => $this->imgInput?->getClientOriginalName(),
            ]);

            report($e);

            $this->alert('error', 'Não foi possível salvar as configurações. Verifique o log.', [
                'position' => 'center',
            ]);
        }
    }

    private function resolverModel(): ModelsConfiguracao
    {
        if ($this->configuracaoId) {
            $model = ModelsConfiguracao::query()->find($this->configuracaoId);

            if ($model) {
                return $model;
            }
        }

        $model = ModelsConfiguracao::current();
        $this->configuracaoId = $model->id;

        return $model;
    }

    public function render()
    {
        return view('livewire.configuracao.configuracao');
    }
}

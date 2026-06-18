<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Log;

/**
 * Logs temporários para depuração do fluxo Configuração::update().
 */
class ConfiguracaoDepuracao
{
    private const CANAL = 'single';

    private const TAG = '[CONFIGURACAO_DEBUG]';

    /**
     * @param  array<string, mixed>  $configuracao
     * @param  array<string, mixed>  $notificacao
     */
    public static function registrarInicio(array $configuracao, array $notificacao, ?Configuracao $model): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPDATE_INICIO', [
            'descricao' => 'Configuracao::update() acionado pelo botão Atualizar',
            'arquivo_blade' => 'resources/views/livewire/configuracao/configuracao.blade.php',
            'metodo_livewire' => 'App\\Livewire\\Configuracao\\Configuracao::update',
            'model_id' => $model?->id,
            'model_existe' => $model?->exists ?? false,
            'configuracao_recebida' => self::resumirConfiguracao($configuracao),
            'notificacao_recebida' => $notificacao,
        ]);
    }

    public static function registrarValidacaoOk(): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('VALIDACAO_OK', [
            'descricao' => 'RulesConfiguracaoTrait::rulesUpdate() passou sem erros',
            'resultado' => 'aprovada',
        ]);
    }

    /**
     * @param  array<string, list<string>>  $erros
     */
    public static function registrarValidacaoFalha(array $erros): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('VALIDACAO_FALHA', [
            'descricao' => 'RulesConfiguracaoTrait::rulesUpdate() bloqueou a execução',
            'resultado' => 'rejeitada',
            'erros' => $erros,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function registrarAntesUpdateModel(Configuracao $model, array $dados): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPDATE_MODEL_ANTES', [
            'descricao' => 'Antes de Configuracao::update() no Eloquent',
            'model_id' => $model->id,
            'dados_enviados' => self::resumirConfiguracao($dados),
            'sql_equivalente' => 'UPDATE configuracoes SET ... WHERE id = ' . $model->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dirty
     */
    public static function registrarDepoisUpdateModel(Configuracao $model, array $dirty, bool $foiAlterado): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPDATE_MODEL_DEPOIS', [
            'descricao' => 'Após Configuracao::update() no Eloquent',
            'model_id' => $model->id,
            'foi_alterado' => $foiAlterado,
            'campos_alterados' => $dirty,
            'nome_persistido' => $model->nome,
            'descricao_persistida' => $model->descricao,
            'tipo_recebimento_persistido' => $model->tipo_recebimento,
        ]);
    }

    public static function registrarFim(bool $sucesso, ?string $mensagem = null): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPDATE_FIM', [
            'descricao' => 'Configuracao::update() finalizado',
            'sucesso' => $sucesso,
            'mensagem' => $mensagem,
        ]);
    }

    /**
     * @param  array<string, mixed>  $diagnostico
     */
    public static function registrarUploadLogoInicio(string $nomeArquivo, array $diagnostico): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPLOAD_LOGO_INICIO', [
            'descricao' => 'Iniciando gravação da logo nas configurações',
            'arquivo_original' => $nomeArquivo,
            'ambiente_storage' => $diagnostico,
        ]);
    }

    /**
     * @param  array<string, mixed>  $contexto
     */
    public static function registrarErro(string $mensagem, array $contexto = []): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('UPDATE_ERRO', array_merge([
            'descricao' => 'Exceção ou erro silencioso em Configuracao::update()',
            'mensagem' => $mensagem,
        ], $contexto));
    }

    /**
     * @param  array<string, mixed>  $configuracao
     * @return array<string, mixed>
     */
    private static function resumirConfiguracao(array $configuracao): array
    {
        $chaves = [
            'id', 'nome', 'descricao', 'tipo_recebimento', 'email', 'logo',
        ];

        $resumo = [];

        foreach ($chaves as $chave) {
            if (array_key_exists($chave, $configuracao)) {
                $resumo[$chave] = $configuracao[$chave];
            }
        }

        $resumo['_total_chaves'] = count($configuracao);

        return $resumo;
    }

    private static function depuracaoAtiva(): bool
    {
        return (bool) config('app.configuracao_debug', true);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private static function log(string $etapa, array $dados): void
    {
        Log::channel(self::CANAL)->info(self::TAG . ' ' . $etapa, $dados);
    }
}

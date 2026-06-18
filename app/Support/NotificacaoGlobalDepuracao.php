<?php

namespace App\Support;

use App\Models\NotificacaoGlobal;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Logs temporários para depuração da Notificação Global.
 * Remover após identificar a causa.
 */
class NotificacaoGlobalDepuracao
{
    private const CANAL = 'single';

    private const TAG = '[NOTIFICACAO_GLOBAL_DEBUG]';

    /**
     * @param  array{
     *     notificacao: ?NotificacaoGlobal,
     *     visivel: bool,
     *     motivo_null: ?string,
     *     etapas: list<array{label: string, ok: bool}>
     * }  $diagnostico
     */
    public static function registrarFluxoHome(?User $user, array $diagnostico, ?NotificacaoGlobal $notificacaoGlobal): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        $registro = NotificacaoGlobal::query()->first();

        self::log('ETAPA_1', [
            'descricao' => 'Registro encontrado na tabela notificacoes_globais',
            'encontrado' => $registro !== null,
            'total_registros' => NotificacaoGlobal::query()->count(),
        ]);

        self::log('ETAPA_2', [
            'descricao' => 'Valores do registro no banco',
            'registro' => $registro ? [
                'id' => $registro->id,
                'ativo_raw' => $registro->getRawOriginal('ativo'),
                'ativo_cast' => $registro->ativo,
                'ativo_normalizado' => NotificacaoGlobal::normalizarBooleano($registro->ativo),
                'titulo' => $registro->titulo,
                'conteudo' => $registro->conteudo,
                'publico_alvo_raw' => $registro->getRawOriginal('publico_alvo'),
                'publico_alvo_cast' => $registro->publico_alvo,
                'publico_alvo_normalizado' => NotificacaoGlobal::normalizarPublicoAlvo($registro->publico_alvo),
                'cor' => $registro->cor,
            ] : null,
        ]);

        $user?->loadMissing('roles');

        self::log('ETAPA_4', [
            'descricao' => 'Usuário logado',
            'usuario' => $user ? [
                'id' => $user->id,
                'nome' => $user->nome,
                'roles' => $user->roles->pluck('name')->values()->all(),
                'role_first' => $user->roles->first()?->name,
            ] : null,
        ]);

        self::log('ETAPA_3', [
            'descricao' => 'Resultado de NotificacaoGlobal::visivelPara(auth()->user())',
            'retorno_tipo' => $notificacaoGlobal ? NotificacaoGlobal::class : 'null',
            'retorno_id' => $notificacaoGlobal?->id,
            'visivel' => $diagnostico['visivel'] ?? false,
            'motivo_null' => $diagnostico['motivo_null'] ?? null,
            'etapas' => $diagnostico['etapas'] ?? [],
        ]);

        self::log('ETAPA_9', [
            'descricao' => 'Primeira linha onde a notificação deixa de existir',
            'primeira_falha' => self::primeiraFalha($diagnostico),
            'motivo_null' => $diagnostico['motivo_null'] ?? null,
        ]);

        self::log('ETAPA_5', [
            'descricao' => 'Home.php enviando $notificacaoGlobal para a view',
            'arquivo' => 'app/Livewire/Home/Home.php',
            'linha' => 67,
            'variavel' => 'notificacaoGlobal',
            'valor' => $notificacaoGlobal ? [
                'id' => $notificacaoGlobal->id,
                'ativo' => $notificacaoGlobal->ativo,
                'titulo' => $notificacaoGlobal->titulo,
            ] : null,
            'eh_null' => $notificacaoGlobal === null,
        ]);
    }

    public static function registrarComponente(?NotificacaoGlobal $notificacao): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        $condicaoPrincipal = (bool) $notificacao;

        self::log('ETAPA_6', [
            'descricao' => 'Componente x-notificacao-global recebendo prop :notificacao',
            'arquivo' => 'resources/views/components/notificacao-global.blade.php',
            'prop_notificacao' => $notificacao ? [
                'id' => $notificacao->id,
                'ativo' => $notificacao->ativo,
                'titulo' => $notificacao->titulo,
                'conteudo' => $notificacao->conteudo,
            ] : null,
            'eh_null' => $notificacao === null,
        ]);

        self::log('ETAPA_8', [
            'descricao' => 'Condições @if no componente Blade',
            'arquivo' => 'resources/views/components/notificacao-global.blade.php',
            'ifs' => [
                'linha_3_if_notificacao' => [
                    'expressao' => '@if ($notificacao)',
                    'resultado' => $condicaoPrincipal,
                    'bloqueia_render' => ! $condicaoPrincipal,
                ],
                'linha_6_filled_titulo' => [
                    'expressao' => '@if (filled($notificacao->titulo))',
                    'resultado' => $notificacao ? filled($notificacao->titulo) : 'nao_avaliado_notificacao_null',
                ],
                'linha_9_filled_conteudo' => [
                    'expressao' => '@if (filled($notificacao->conteudo))',
                    'resultado' => $notificacao ? filled($notificacao->conteudo) : 'nao_avaliado_notificacao_null',
                ],
            ],
            'primeiro_if_false' => self::primeiroIfFalseComponente($notificacao),
        ]);

        self::log('ETAPA_7', [
            'descricao' => 'Componente Blade sendo renderizado',
            'renderizado' => $condicaoPrincipal,
            'motivo_nao_renderizar' => $condicaoPrincipal
                ? null
                : 'Linha 3: @if ($notificacao) retornou false — prop é null',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function registrarSalvamentoFormulario(array $payload): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('SALVAR_FORMULARIO', [
            'descricao' => 'Valor recebido do formulário Livewire (Configuracao::update)',
            'ativo' => $payload['ativo'] ?? null,
            'ativo_tipo' => isset($payload['ativo']) ? gettype($payload['ativo']) : 'ausente',
            'ativo_normalizado' => NotificacaoGlobal::normalizarBooleano($payload['ativo'] ?? false),
            'payload' => $payload,
        ]);
    }

    /**
     * @param  array<string, mixed>  $recebido
     * @param  array<string, mixed>  $validado
     */
    public static function registrarSalvamentoValidado(array $recebido, array $validado): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('SALVAR_VALIDADO', [
            'descricao' => 'Valor após validação (NotificacaoGlobalController::salvar)',
            'recebido_ativo' => $recebido['ativo'] ?? null,
            'recebido_ativo_tipo' => isset($recebido['ativo']) ? gettype($recebido['ativo']) : 'ausente',
            'validado_ativo' => $validado['ativo'] ?? null,
            'validado_ativo_tipo' => isset($validado['ativo']) ? gettype($validado['ativo']) : 'ausente',
            'validado_ativo_normalizado' => NotificacaoGlobal::normalizarBooleano($validado['ativo'] ?? false),
        ]);
    }

    public static function registrarSalvamentoBanco(NotificacaoGlobal $registro): void
    {
        if (! self::depuracaoAtiva()) {
            return;
        }

        self::log('SALVAR_BANCO', [
            'descricao' => 'Valor persistido no banco (NotificacaoGlobal::salvarOuAtualizar)',
            'id' => $registro->id,
            'ativo_raw' => $registro->getRawOriginal('ativo'),
            'ativo_cast' => $registro->ativo,
            'ativo_normalizado' => NotificacaoGlobal::normalizarBooleano($registro->ativo),
            'titulo' => $registro->titulo,
            'publico_alvo' => $registro->publico_alvo,
        ]);
    }

    /**
     * @param  array{etapas?: list<array{label: string, ok: bool}>, motivo_null?: ?string}  $diagnostico
     */
    private static function primeiraFalha(array $diagnostico): ?string
    {
        if (! empty($diagnostico['motivo_null'])) {
            return $diagnostico['motivo_null'];
        }

        foreach ($diagnostico['etapas'] ?? [] as $etapa) {
            if (! ($etapa['ok'] ?? true)) {
                return $etapa['label'] ?? 'etapa_desconhecida';
            }
        }

        return null;
    }

    private static function primeiroIfFalseComponente(?NotificacaoGlobal $notificacao): ?string
    {
        if (! $notificacao) {
            return 'notificacao-global.blade.php:3 — @if ($notificacao) = false';
        }

        return null;
    }

    private static function depuracaoAtiva(): bool
    {
        return (bool) config('app.notificacao_global_debug', true);
    }

  /**
     * @param  array<string, mixed>  $dados
     */
    private static function log(string $etapa, array $dados): void
    {
        Log::channel(self::CANAL)->info(self::TAG . ' ' . $etapa, $dados);
    }
}

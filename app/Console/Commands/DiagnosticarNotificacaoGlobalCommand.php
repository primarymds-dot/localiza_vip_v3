<?php

namespace App\Console\Commands;

use App\Models\NotificacaoGlobal;
use App\Models\User;
use Illuminate\Console\Command;

class DiagnosticarNotificacaoGlobalCommand extends Command
{
    protected $signature = 'notificacao-global:diagnosticar {--user= : ID do usuário para simular visibilidade}';

    protected $description = 'Diagnostica registro, visibilidade e motivo de ocultação da notificação global';

    public function handle(): int
    {
        $registro = NotificacaoGlobal::query()->first();

        $this->info('=== 1. Registro em notificacoes_globais ===');

        if (! $registro) {
            $this->warn('Nenhum registro encontrado.');

            return self::FAILURE;
        }

        $this->table(
            ['Campo', 'Valor'],
            [
                ['id', (string) $registro->id],
                ['ativo (raw)', var_export($registro->getRawOriginal('ativo'), true)],
                ['ativo (normalizado)', NotificacaoGlobal::normalizarBooleano($registro->ativo) ? 'true' : 'false'],
                ['titulo', (string) ($registro->titulo ?? '')],
                ['conteudo', (string) ($registro->conteudo ?? '')],
                ['publico_alvo (raw)', (string) ($registro->getRawOriginal('publico_alvo') ?? '')],
                ['publico_alvo (normalizado)', json_encode(NotificacaoGlobal::normalizarPublicoAlvo($registro->publico_alvo), JSON_UNESCAPED_UNICODE)],
                ['cor', (string) ($registro->cor ?? '')],
            ]
        );

        $userId = $this->option('user');

        if (! $userId) {
            $this->warn('Informe --user=ID para simular NotificacaoGlobal::visivelPara().');

            return self::SUCCESS;
        }

        $user = User::with('roles')->find($userId);

        if (! $user) {
            $this->error("Usuário {$userId} não encontrado.");

            return self::FAILURE;
        }

        $roles = $user->roles->pluck('name')->all();

        $this->newLine();
        $this->info('=== 6. Usuário logado ===');
        $this->line('ID: ' . $user->id);
        $this->line('Nome: ' . $user->nome);
        $this->line('Roles: ' . (empty($roles) ? '(nenhuma)' : implode(', ', $roles)));

        $diagnostico = NotificacaoGlobal::diagnosticoVisibilidade($user);

        $this->newLine();
        $this->info('=== 2 e 3. visivelPara() / componente ===');
        $this->line('Retorno visivelPara: ' . ($diagnostico['visivel'] ? 'NotificacaoGlobal#' . $registro->id : 'null'));
        $this->line('Componente receberia: ' . ($diagnostico['visivel'] ? 'objeto válido' : 'null'));
        $this->line('Blade renderizaria @if ($notificacao): ' . ($diagnostico['visivel'] ? 'SIM' : 'NÃO'));

        $this->newLine();
        $this->info('=== Onde $notificacaoGlobal vira null ===');
        $this->line($diagnostico['motivo_null'] ?? 'Não se torna null — deve aparecer na Home.');

        if (! empty($diagnostico['etapas'])) {
            $this->newLine();
            $this->table(['Etapa', 'Passou?'], collect($diagnostico['etapas'])->map(
                fn (array $etapa) => [$etapa['label'], $etapa['ok'] ? 'SIM' : 'NÃO']
            )->all());
        }

        return self::SUCCESS;
    }
}

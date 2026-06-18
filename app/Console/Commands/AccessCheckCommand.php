<?php

namespace App\Console\Commands;

use App\Support\ControleAcesso;
use Illuminate\Console\Command;

class AccessCheckCommand extends Command
{
    protected $signature = 'access:check';

    protected $description = 'Verifica usuários vencidos, bloqueia automaticamente e gera relatório';

    public function handle(): int
    {
        $this->info('Iniciando auditoria de acesso...');
        $this->newLine();

        $relatorio = ControleAcesso::auditarVencidos();

        $this->line('=== USUÁRIOS BLOQUEADOS AGORA ===');
        if (count($relatorio['bloqueados']) === 0) {
            $this->comment('Nenhum usuário ativo foi bloqueado nesta execução.');
        } else {
            $this->table(
                ['Nome', 'E-mail', 'Perfil', 'Vencimento', 'Motivo'],
                collect($relatorio['bloqueados'])->map(fn ($item) => [
                    $item['nome'],
                    $item['email'],
                    $item['role'],
                    $item['vencimento'],
                    $item['motivo'],
                ])->all()
            );
        }

        $this->newLine();
        $this->line('=== USUÁRIOS JÁ BLOQUEADOS / SEM VENCIMENTO ===');
        if (count($relatorio['ja_bloqueados']) === 0) {
            $this->comment('Nenhum usuário nesta situação.');
        } else {
            $this->table(
                ['Nome', 'E-mail', 'Perfil', 'Vencimento', 'Motivo'],
                collect($relatorio['ja_bloqueados'])->map(fn ($item) => [
                    $item['nome'],
                    $item['email'],
                    $item['role'],
                    $item['vencimento'],
                    $item['motivo'],
                ])->all()
            );
        }

        $this->newLine();
        $this->line('=== USUÁRIOS ATIVOS COM ACESSO VÁLIDO ===');
        $this->info('Total: ' . count($relatorio['ativos']));

        if (count($relatorio['ativos']) > 0) {
            $this->table(
                ['Nome', 'E-mail', 'Perfil', 'Vencimento'],
                collect($relatorio['ativos'])->map(fn ($item) => [
                    $item['nome'],
                    $item['email'],
                    $item['role'],
                    $item['vencimento'],
                ])->all()
            );
        }

        $this->newLine();
        $this->info('Auditoria concluída.');
        $this->line('Bloqueados agora: ' . count($relatorio['bloqueados']));
        $this->line('Já bloqueados: ' . count($relatorio['ja_bloqueados']));
        $this->line('Ativos válidos: ' . count($relatorio['ativos']));

        return self::SUCCESS;
    }
}

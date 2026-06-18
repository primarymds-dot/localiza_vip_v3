<?php

namespace App\Console\Commands;

use App\Support\BackupService;
use Illuminate\Console\Command;

class BackupRunCommand extends Command
{
    protected $signature = 'backup:run {--auto : Marca o backup como automatico (agendado)}';

    protected $description = 'Gera backup do banco MySQL e registra no historico';

    public function handle(): int
    {
        $automatico = (bool) $this->option('auto');

        $this->info($automatico ? 'Iniciando backup automatico...' : 'Iniciando backup manual...');

        try {
            $result = BackupService::run(automatico: $automatico);
            $registro = $result['registro'];
            $resumo = $result['resumo'];

            $this->info("Backup concluido: {$registro->arquivo}");
            $this->line("  Metodo: {$registro->metodo}");
            $this->line('  Tamanho: '.$registro->tamanhoFormatado());
            $this->line('  Caminho: '.BackupService::pathFor($registro->arquivo));

            if (isset($resumo['registros']) && is_array($resumo['registros'])) {
                $this->newLine();
                $this->line('Registros incluidos:');
                foreach ($resumo['registros'] as $tabela => $total) {
                    $this->line("  - {$tabela}: {$total}");
                }
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Falha ao gerar backup: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

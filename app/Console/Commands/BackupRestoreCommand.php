<?php

namespace App\Console\Commands;

use App\Support\BackupService;
use Illuminate\Console\Command;

class BackupRestoreCommand extends Command
{
    protected $signature = 'backup:restore {arquivo : Nome do arquivo .sql em storage/backups} {--force : Confirma restauracao sem prompt}';

    protected $description = 'Restaura um backup SQL do diretorio storage/backups';

    public function handle(): int
    {
        $arquivo = basename((string) $this->argument('arquivo'));

        if (! $this->option('force') && ! $this->confirm("Restaurar o backup \"{$arquivo}\"? Isso substituira dados atuais.", false)) {
            $this->warn('Restauracao cancelada.');

            return self::FAILURE;
        }

        try {
            BackupService::restore($arquivo);
            $this->info("Backup \"{$arquivo}\" restaurado com sucesso.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Falha ao restaurar backup: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

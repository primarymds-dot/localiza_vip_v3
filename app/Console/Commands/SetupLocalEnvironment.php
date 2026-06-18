<?php

namespace App\Console\Commands;

use App\Models\Configuracao;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SetupLocalEnvironment extends Command
{
    protected $signature = 'app:setup-local {--fresh : Drop all tables and re-run migrations}';

    protected $description = 'Configura o ambiente local: migrations, seeders, usuario Master e caches';

    public function handle(): int
    {
        $this->info('Iniciando configuracao do ambiente local...');

        if ($this->option('fresh')) {
            $this->warn('Executando migrate:fresh...');
            Artisan::call('migrate:fresh', ['--force' => true]);
            $this->line(Artisan::output());
        } else {
            Artisan::call('migrate', ['--force' => true]);
            $this->line(Artisan::output());
        }

        Artisan::call('db:seed', ['--force' => true]);
        $this->line(Artisan::output());

        Artisan::call('app:seed-roles');
        $this->line(Artisan::output());

        Artisan::call('app:ensure-master');
        $this->line(Artisan::output());

        Configuracao::current();

        if (! file_exists(public_path('storage'))) {
            $this->ensureStorageLink();
        }

        $this->clearCaches();

        $this->newLine();
        $this->info('Ambiente local configurado com sucesso.');
        $this->table(
            ['Campo', 'Valor'],
            [
                ['URL', config('app.url')],
                ['E-mail', 'master@gmail.com'],
                ['Senha', '102030'],
                ['Role', 'Master'],
            ]
        );

        return self::SUCCESS;
    }

    private function clearCaches(): void
    {
        foreach (['optimize:clear', 'config:clear', 'route:clear', 'cache:clear', 'view:clear'] as $command) {
            Artisan::call($command);
        }

        $this->info('Caches limpos.');
    }

    private function ensureStorageLink(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        if (file_exists($link)) {
            return;
        }

        if (! is_dir($target)) {
            mkdir($target, 0755, true);
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            $cmd = sprintf('mklink /J "%s" "%s"', $link, $target);
            exec($cmd, $output, $code);

            if ($code === 0) {
                $this->info('Link public/storage criado (junction Windows).');
                return;
            }
        }

        Artisan::call('storage:link');
        $this->line(Artisan::output());
    }
}

<?php

namespace App\Console\Commands;

use App\Support\EnsureMasterUser;
use Spatie\Permission\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DoctorEnvironment extends Command
{
    protected $signature = 'app:doctor';

    protected $description = 'Diagnostica o ambiente Laravel e lista problemas encontrados';

    public function handle(): int
    {
        $issues = 0;

        $this->info('Diagnostico do ambiente Localiza VIP');
        $this->newLine();

        $issues += $this->checkPhp();
        $issues += $this->checkEnv();
        $issues += $this->checkDatabase();
        $issues += $this->checkMigrations();
        $issues += $this->checkStorage();
        $issues += $this->checkPublicPath();
        $issues += $this->checkDependencies();
        $issues += $this->checkRoles();
        $issues += $this->checkMasterAuth();

        if (app()->environment('production')) {
            $issues += $this->checkProductionSecurity();
        }

        $this->newLine();
        if ($issues === 0) {
            $this->info('Nenhum problema critico encontrado.');
            return self::SUCCESS;
        }

        $this->warn("Total de problemas encontrados: {$issues}");
        $this->line('Execute: php artisan app:setup-local');

        return self::FAILURE;
    }

    private function checkPhp(): int
    {
        $this->line('--- PHP ---');
        $version = PHP_VERSION;
        $ok = version_compare($version, '8.1.0', '>=');
        $this->line($ok ? "[OK] PHP {$version}" : "[ERRO] PHP {$version} (requer >= 8.1)");

        $extensions = ['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'bcmath', 'fileinfo'];
        $missing = array_filter($extensions, fn ($ext) => ! extension_loaded($ext));

        if ($missing) {
            $this->error('[ERRO] Extensoes ausentes: '.implode(', ', $missing));
            return 1 + count($missing);
        }

        $this->line('[OK] Extensoes PHP necessarias');
        return $ok ? 0 : 1;
    }

    private function checkEnv(): int
    {
        $this->newLine();
        $this->line('--- .env ---');
        $issues = 0;

        if (! file_exists(base_path('.env'))) {
            $this->error('[ERRO] Arquivo .env ausente');
            return 1;
        }

        if (empty(config('app.key'))) {
            $this->error('[ERRO] APP_KEY nao configurada');
            $issues++;
        } else {
            $this->line('[OK] APP_KEY configurada');
        }

        $required = [
            'APP_ENV' => config('app.env'),
            'APP_URL' => config('app.url'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
        ];

        foreach ($required as $key => $value) {
            if (empty($value)) {
                $this->error("[ERRO] {$key} vazio");
                $issues++;
            }
        }

        if ($issues === 0) {
            $this->line('[OK] Variaveis principais do .env');
        }

        return $issues;
    }

    private function checkDatabase(): int
    {
        $this->newLine();
        $this->line('--- Banco de dados ---');

        try {
            DB::connection()->getPdo();
            $this->line('[OK] Conexao MySQL: '.config('database.connections.mysql.database'));
            return 0;
        } catch (\Throwable $e) {
            $this->error('[ERRO] Falha na conexao: '.$e->getMessage());
            $this->line('  Verifique se MySQL esta rodando e se o banco "'.config('database.connections.mysql.database').'" existe.');
            return 1;
        }
    }

    private function checkMigrations(): int
    {
        $this->newLine();
        $this->line('--- Migrations ---');

        try {
            $pending = collect(File::glob(database_path('migrations/*.php')))
                ->map(fn ($file) => pathinfo($file, PATHINFO_FILENAME))
                ->diff(
                    DB::table('migrations')->pluck('migration')
                );

            if ($pending->isEmpty()) {
                $this->line('[OK] Todas as migrations foram executadas');
                return 0;
            }

            $this->warn('[AVISO] Migrations pendentes: '.$pending->count());
            foreach ($pending->take(5) as $migration) {
                $this->line("  - {$migration}");
            }

            return 1;
        } catch (\Throwable $e) {
            $this->error('[ERRO] Nao foi possivel verificar migrations: '.$e->getMessage());
            return 1;
        }
    }

    private function checkStorage(): int
    {
        $this->newLine();
        $this->line('--- Storage / Cache ---');
        $issues = 0;

        $paths = [
            storage_path('logs'),
            storage_path('framework/cache'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('app/public'),
            base_path('bootstrap/cache'),
        ];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                $this->error("[ERRO] Pasta ausente: {$path}");
                $issues++;
                continue;
            }

            if (! is_writable($path)) {
                $this->error("[ERRO] Sem permissao de escrita: {$path}");
                $issues++;
            }
        }

        if ($issues === 0) {
            $this->line('[OK] Pastas storage e bootstrap/cache');
        }

        if (! file_exists(public_path('storage'))) {
            $this->warn('[AVISO] Link public/storage ausente (execute php artisan storage:link)');
            $issues++;
        } else {
            $this->line('[OK] Link public/storage');
        }

        return $issues;
    }

    private function checkPublicPath(): int
    {
        $this->newLine();
        $this->line('--- Public path ---');

        $publicPath = public_path();

        if (! is_dir($publicPath)) {
            $this->error("[ERRO] Pasta publica inexistente: {$publicPath}");
            return 1;
        }

        if (! file_exists(public_path('index.php'))) {
            $this->error('[ERRO] index.php nao encontrado em public_path()');
            return 1;
        }

        $this->line("[OK] public_path: {$publicPath}");
        return 0;
    }

    private function checkDependencies(): int
    {
        $this->newLine();
        $this->line('--- Dependencias ---');
        $issues = 0;

        if (! is_dir(base_path('vendor'))) {
            $this->error('[ERRO] vendor/ ausente. Execute: composer install');
            $issues++;
        } else {
            $this->line('[OK] vendor/ presente');
        }

        if (file_exists(base_path('package.json')) && ! is_dir(base_path('node_modules'))) {
            $this->warn('[AVISO] node_modules ausente (opcional se usar assets estaticos em public/assets)');
        }

        return $issues;
    }

    private function checkRoles(): int
    {
        $this->newLine();
        $this->line('--- Roles Spatie ---');

        try {
            $count = Role::count();

            if ($count >= 4) {
                $this->line('[OK] Roles cadastradas: '.$count);

                return 0;
            }

            $this->error("[ERRO] Tabela roles vazia ou incompleta ({$count}/4)");
            $this->line('  Execute: php artisan app:seed-roles');

            return 1;
        } catch (\Throwable $e) {
            $this->warn('[AVISO] Nao foi possivel verificar roles: '.$e->getMessage());

            return 1;
        }
    }

    private function checkMasterAuth(): int
    {
        $this->newLine();
        $this->line('--- Autenticacao master ---');

        try {
            $result = EnsureMasterUser::verify();

            if ($result['ok']) {
                $this->line('[OK] master@gmail.com / 102030 (Hash::check e Auth::attempt)');
                return 0;
            }

            $this->error('[ERRO] '.$result['message']);
            $this->line('  Execute: php artisan app:recover-master --force');
            $this->line('  Ou:     php artisan app:ensure-master');

            return 1;
        } catch (\Throwable $e) {
            $this->warn('[AVISO] Nao foi possivel validar autenticacao: '.$e->getMessage());
            return 1;
        }
    }

    private function checkProductionSecurity(): int
    {
        $this->newLine();
        $this->line('--- Seguranca (producao) ---');
        $issues = 0;

        if (config('app.debug')) {
            $this->error('[ERRO] APP_DEBUG=true em producao');
            $issues++;
        } else {
            $this->line('[OK] APP_DEBUG desativado');
        }

        if (! str_starts_with((string) config('app.url'), 'https://')) {
            $this->error('[ERRO] APP_URL deve usar https:// em producao');
            $issues++;
        } else {
            $this->line('[OK] APP_URL com HTTPS');
        }

        if (! config('security.force_https')) {
            $this->warn('[AVISO] FORCE_HTTPS=false (recomendado: true)');
            $issues++;
        } else {
            $this->line('[OK] FORCE_HTTPS ativo');
        }

        if (! config('security.trust_hosts')) {
            $this->warn('[AVISO] TRUST_HOSTS=false (recomendado: true)');
            $issues++;
        } else {
            $this->line('[OK] TRUST_HOSTS ativo');
        }

        if (empty(config('security.trusted_proxies'))) {
            $this->warn('[AVISO] TRUSTED_PROXIES vazio (use * com Cloudflare)');
            $issues++;
        } else {
            $this->line('[OK] TRUSTED_PROXIES configurado');
        }

        if (! config('security.block_direct_ip')) {
            $this->warn('[AVISO] BLOCK_DIRECT_IP_ACCESS=false (recomendado: true)');
            $issues++;
        } else {
            $this->line('[OK] Bloqueio de acesso direto ao IP');
        }

        if (config('security.block_direct_ip') && empty(config('security.canonical_host'))) {
            $this->error('[ERRO] APP_CANONICAL_HOST vazio com bloqueio de IP ativo');
            $issues++;
        }

        if (config('session.secure') !== true) {
            $this->warn('[AVISO] SESSION_SECURE_COOKIE nao esta true');
            $issues++;
        } else {
            $this->line('[OK] Cookies de sessao seguros (HTTPS)');
        }

        $allowlist = config('security.admin_ip_allowlist', []);

        if ($allowlist !== []) {
            $this->line('[OK] ADMIN_IP_ALLOWLIST ativo (' . count($allowlist) . ' IP(s))');
        } else {
            $this->line('[INFO] ADMIN_IP_ALLOWLIST vazio (rotas Master abertas por IP)');
        }

        return $issues;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EnsureMasterUser;
use Illuminate\Console\Command;

class RecoverMasterAccessCommand extends Command
{
    protected $signature = 'app:recover-master
                            {--force : Redefine a senha do Master mesmo que o hash atual seja valido}
                            {--password= : Senha de recuperacao (padrao: config master.password)}';

    protected $description = 'Restaura o acesso administrativo Master em caso de perda de senha (afeta apenas o usuario de emergencia)';

    public function handle(): int
    {
        $email = EnsureMasterUser::recoveryEmail();
        $password = $this->option('password') ?: EnsureMasterUser::recoveryPassword();
        $force = (bool) $this->option('force');

        if ($this->option('password')) {
            $erros = \App\Support\SenhaMaster::validar($password);

            if ($erros !== []) {
                foreach ($erros as $erro) {
                    $this->error($erro);
                }

                return self::FAILURE;
            }
        }

        $existing = User::withTrashed()->where('email', $email)->first();

        if ($existing && ! $existing->trashed() && $force && app()->environment('production')) {
            if (! $this->confirm("Producao: redefinir senha do Master ({$email})?", false)) {
                $this->warn('Operacao cancelada.');

                return self::FAILURE;
            }
        }

        if ($existing && ! $existing->trashed() && $force === false) {
            $hashValid = \Illuminate\Support\Facades\Hash::check($password, (string) $existing->password);

            if ($hashValid && $existing->hasRole('Master') && $existing->status === 'Ativado') {
                $this->info("Master ja esta acessivel ({$email}). Use --force para redefinir a senha.");

                return $this->reportVerification($password);
            }
        }

        $this->info('Recuperando acesso Master de emergencia...');
        $this->line("  E-mail alvo: {$email}");
        $this->line('  Demais usuarios nao serao alterados.');
        $this->newLine();

        $result = EnsureMasterUser::recover(
            forcePassword: $force,
            password: $password,
        );

        $master = $result['user'];

        $this->info("Usuario Master configurado (ID: {$master->id}).");

        if (count($result['actions']) > 0) {
            $this->newLine();
            $this->line('Acoes executadas:');
            foreach ($result['actions'] as $action) {
                $this->line("  - {$action}");
            }
        } else {
            $this->line('Nenhuma alteracao necessaria no usuario de emergencia.');
        }

        if (! empty($result['senha_definida']) && $result['password_reset']) {
            $this->newLine();
            $this->warn('Senha definida nesta execucao (anote agora — nao sera exibida novamente):');
            $this->line('  ' . (app()->environment('production') ? '********' : $result['senha_definida']));
            $password = $result['senha_definida'];
        }

        return $this->reportVerification($password);
    }

    private function reportVerification(string $password): int
    {
        $result = EnsureMasterUser::verify($password);

        $maskPassword = app()->environment('production');
        $passwordDisplay = $maskPassword ? '********' : $password;

        $this->newLine();
        $this->table(
            ['Verificacao', 'Resultado'],
            [
                ['E-mail', $result['email'] ?? EnsureMasterUser::recoveryEmail()],
                ['Senha', $passwordDisplay],
                ['Status', $result['status'] ?? '-'],
                ['Role Master', ($result['has_role'] ?? false) ? 'sim' : 'nao'],
                ['Hash bcrypt', ($result['password_is_hashed'] ?? false) ? 'sim' : 'nao'],
                ['Hash::check', ($result['hash_check'] ?? false) ? 'sim' : 'nao'],
                ['Auth::attempt', ($result['auth_attempt'] ?? false) ? 'sim' : 'nao'],
            ]
        );

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}

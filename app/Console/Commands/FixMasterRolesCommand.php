<?php

namespace App\Console\Commands;

use App\Support\MasterRoleAccess;
use Illuminate\Console\Command;

class FixMasterRolesCommand extends Command
{
    protected $signature = 'app:fix-master-roles';

    protected $description = 'Cria roles/permissoes e vincula a conta Master principal (sem alterar senha ou e-mail)';

    public function handle(): int
    {
        $this->info('Corrigindo perfis de acesso do master...');

        $result = MasterRoleAccess::ensure();

        if (isset($result['error'])) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        if (count($result['created']) > 0) {
            $this->info('Registros criados:');
            foreach ($result['created'] as $item) {
                $this->line("  - {$item}");
            }
        } else {
            $this->line('Nenhum registro novo necessario (estrutura ja existia).');
        }

        $report = MasterRoleAccess::report();

        $this->newLine();
        $this->table(
            ['Tabela', 'Registros'],
            [
                ['roles', count($report['roles'])],
                ['permissions', $report['permissions_count']],
                ['role_has_permissions', $report['role_permissions_count']],
                ['model_has_roles (master)', count($report['master']['model_has_roles'] ?? [])],
            ]
        );

        $this->newLine();
        $this->info('Roles no banco:');
        foreach ($report['roles'] as $role) {
            $this->line("  [{$role['id']}] {$role['name']} ({$role['guard_name']})");
        }

        if ($report['master']) {
            $this->newLine();
            $this->info("Master ID {$report['master']['id']} — roles: ".implode(', ', $report['master']['roles'] ?: ['nenhuma']));
        }

        $emailPrincipal = MasterRoleAccess::emailPrincipal();

        if (! ($result['linked'] ?? false)) {
            $this->error('Falha ao vincular role Master ao usuario '.$emailPrincipal);

            return self::FAILURE;
        }

        $this->info($emailPrincipal.' vinculado a role Master. Acesso ao painel liberado.');

        return self::SUCCESS;
    }
}

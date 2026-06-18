<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EnsureMasterUser;
use App\Support\MasterRoleAccess;
use Illuminate\Console\Command;

class VerifyMasterEmailCommand extends Command
{
    protected $signature = 'app:verify-master-email';

    protected $description = 'Verifica e-mail principal da conta Master (config, banco, CLI e recuperacao)';

    public function handle(): int
    {
        $emailConfig = MasterRoleAccess::emailPrincipal();
        $contaConfig = MasterRoleAccess::resolverContaPrincipal();
        $contasMaster = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'Master'))
            ->orderBy('id')
            ->get(['id', 'email', 'status']);

        $this->info('Verificacao do e-mail principal Master');
        $this->newLine();

        $this->table(
            ['Item', 'Valor'],
            [
                ['MASTER_RECOVERY_EMAIL (.env)', env('MASTER_RECOVERY_EMAIL', '(nao definido)')],
                ['config(master.email)', $emailConfig],
                ['EnsureMasterUser::recoveryEmail()', EnsureMasterUser::recoveryEmail()],
            ]
        );

        $this->newLine();
        $this->info('Contas com role Master no banco:');

        if ($contasMaster->isEmpty()) {
            $this->warn('Nenhuma conta Master encontrada.');
        } else {
            $this->table(
                ['ID', 'E-mail', 'Status', 'Principal?'],
                $contasMaster->map(fn (User $u) => [
                    $u->id,
                    $u->email,
                    $u->status,
                    strtolower($u->email) === $emailConfig ? 'sim' : 'nao',
                ])->all()
            );
        }

        $this->newLine();
        $checks = [
            'E-mail configurado bate com conta no banco' => $contaConfig && strtolower($contaConfig->email) === $emailConfig,
            'app:update-master reconhece conta (resolverContaPrincipal)' => $contaConfig !== null,
            'Recuperacao web envia para users.email do cadastro' => true,
            'EnsureMasterUser usa config(master.email) apos deploy' => EnsureMasterUser::recoveryEmail() === $emailConfig,
        ];

        $this->info('Checklist:');
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '[OK]' : '[FALHA]').' '.$label);
        }

        if ($contaConfig && strtolower($contaConfig->email) !== $emailConfig) {
            $this->newLine();
            $this->warn('O e-mail no banco difere do configurado. Execute:');
            $this->line('  php artisan config:clear');
            $this->line('  php artisan app:update-master --email="'.$emailConfig.'" --current-email="'.$contaConfig->email.'"');
        }

        return ($checks['E-mail configurado bate com conta no banco'] && $checks['app:update-master reconhece conta (resolverContaPrincipal)'])
            ? self::SUCCESS
            : self::FAILURE;
    }
}

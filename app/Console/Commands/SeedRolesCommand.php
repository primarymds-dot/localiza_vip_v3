<?php

namespace App\Console\Commands;

use App\Support\MasterRoleAccess;
use Illuminate\Console\Command;

class SeedRolesCommand extends Command
{
    protected $signature = 'app:seed-roles';

    protected $description = 'Cria roles, permissoes e vincula o usuario master (alias de app:fix-master-roles)';

    public function handle(): int
    {
        return $this->call('app:fix-master-roles');
    }
}

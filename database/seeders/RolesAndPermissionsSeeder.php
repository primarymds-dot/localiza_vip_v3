<?php

namespace Database\Seeders;

use App\Support\MasterRoleAccess;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Criando roles, permissoes e vinculo do master...');

        $result = MasterRoleAccess::ensure();

        foreach ($result['created'] as $item) {
            $this->command?->line("  criado: {$item}");
        }

        $this->command?->info(
            'Master vinculado a '.($result['role'] ?? 'nenhuma role')
        );
    }
}

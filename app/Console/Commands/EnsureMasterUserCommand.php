<?php

namespace App\Console\Commands;

use App\Support\EnsureMasterUser;
use Illuminate\Console\Command;

class EnsureMasterUserCommand extends Command
{
    protected $signature = 'app:ensure-master';

    protected $description = 'Garante o usuario master de emergencia com senha bcrypt e valida Auth::attempt';

    public function handle(): int
    {
        $master = EnsureMasterUser::run();

        $this->info("Usuario master configurado (ID: {$master->id}).");

        $password = EnsureMasterUser::recoveryPassword();
        $result = EnsureMasterUser::verify($password);

        $passwordDisplay = app()->environment('production') ? '********' : $password;

        $this->table(
            ['Verificacao', 'Resultado'],
            [
                ['E-mail', EnsureMasterUser::recoveryEmail()],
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

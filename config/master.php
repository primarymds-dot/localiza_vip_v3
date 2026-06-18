<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Usuário Master de emergência
    |--------------------------------------------------------------------------
    |
    | Credenciais usadas por app:ensure-master e app:recover-master para
    | garantir ou restaurar o acesso administrativo via terminal.
    |
    */

    'email' => env('MASTER_RECOVERY_EMAIL', 'master@gmail.com'),

    'password' => env('MASTER_RECOVERY_PASSWORD', '102030'),

];

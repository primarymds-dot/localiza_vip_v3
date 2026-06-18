<?php

/**
 * Diagnostica e corrige autenticacao do master.
 * Escreve resultado em storage/logs/auth-diagnosis.json
 * Uso: php scripts/diagnose-and-fix-auth.php
 */

$root = dirname(__DIR__);
$outFile = $root.'/storage/logs/auth-diagnosis.json';

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Support\RolesCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

$result = [
    'ran_at' => date('c'),
    'sql' => [],
    'user' => null,
    'hash_check_before' => null,
    'hash_check_after' => null,
    'auth_attempt' => null,
    'actions' => [],
    'error' => null,
];

try {
    $email = 'master@gmail.com';
    $plain = '102030';

    $result['sql'][] = "SELECT u.id, u.nome, u.email, u.password, u.status, u.deleted_at,
        (SELECT r.name FROM model_has_roles mhr
         JOIN roles r ON r.id = mhr.role_id
         WHERE mhr.model_id = u.id AND mhr.model_type = 'App\\\\Models\\\\User' LIMIT 1) AS role
        FROM users u WHERE u.email = '{$email}'";

    $rows = DB::select(
        "SELECT u.id, u.nome, u.email, u.password, u.status, u.deleted_at,
            (SELECT r.name FROM model_has_roles mhr
             JOIN roles r ON r.id = mhr.role_id
             WHERE mhr.model_id = u.id AND mhr.model_type = ?
             LIMIT 1) AS role
         FROM users u
         WHERE u.email = ?",
        [User::class, $email]
    );

    $withTrashed = DB::select(
        "SELECT u.id, u.nome, u.email, u.password, u.status, u.deleted_at
         FROM users u WHERE u.email = ?",
        [$email]
    );

    $result['user_all_rows'] = array_map(fn ($r) => (array) $r, $withTrashed);
    $result['user'] = isset($rows[0]) ? (array) $rows[0] : null;

    if ($result['user']) {
        $pwd = (string) $result['user']['password'];
        $result['password_is_bcrypt'] = Hash::isHashed($pwd);
        $result['password_length'] = strlen($pwd);
        $result['password_prefix'] = substr($pwd, 0, 7);
        $result['hash_check_before'] = Hash::check($plain, $pwd);
    }

    RolesCatalog::seed();
    $result['roles_count'] = Role::count();

    $master = User::withTrashed()->where('email', $email)->first();

    if ($master && $master->trashed()) {
        $master->restore();
        $result['actions'][] = 'restored_soft_deleted_user';
    }

    if (! $master) {
        $master = new User();
        $master->email = $email;
        $result['actions'][] = 'created_new_user';
    }

    $master->fill([
        'cpf_cnpj' => '000.000.000-00',
        'login' => 'master',
        'nome' => 'Master',
        'telefone' => '(99) 99999-9999',
        'status' => 'Ativado',
        'status_vendedor' => 'Ativado',
    ]);

    $needsFix = ! $master->password || ! Hash::check($plain, (string) $master->password);

    if ($needsFix) {
        $master->forceFill(['password' => Hash::make($plain)]);
        $result['actions'][] = 'password_reset_with_hash_make';
    }

    $master->save();
    $master->syncRoles(['Master']);
    $result['actions'][] = 'synced_master_role';

    $fresh = User::where('email', $email)->first();
    $result['user_after'] = [
        'id' => $fresh->id,
        'nome' => $fresh->nome,
        'email' => $fresh->email,
        'password' => $fresh->password,
        'status' => $fresh->status,
        'ativo' => $fresh->status,
        'role' => $fresh->roles->first()?->name,
        'deleted_at' => $fresh->deleted_at,
    ];

    $result['hash_check_after'] = Hash::check($plain, (string) $fresh->password);

    Auth::logout();
    $result['auth_attempt'] = Auth::attempt(['email' => $email, 'password' => $plain]);
    if ($result['auth_attempt']) {
        Auth::logout();
    }

    $result['ok'] = $result['hash_check_after'] && $result['auth_attempt'];
} catch (Throwable $e) {
    $result['error'] = $e->getMessage();
    $result['ok'] = false;
}

file_put_contents($outFile, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
exit($result['ok'] ? 0 : 1);

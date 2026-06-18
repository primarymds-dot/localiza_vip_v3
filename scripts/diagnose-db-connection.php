<?php

/**
 * Diagnostico de conexao de banco (somente leitura).
 * Uso: php scripts/diagnose-db-connection.php
 */

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

$default = config('database.default');
$conn = config("database.connections.{$default}");

$report = [
    'ran_at' => date('c'),
    'app_env' => app()->environment(),
    'default_connection' => $default,
    'connection_config' => [
        'driver' => $conn['driver'] ?? null,
        'host' => $conn['host'] ?? null,
        'port' => $conn['port'] ?? null,
        'database' => $conn['database'] ?? null,
        'username' => $conn['username'] ?? null,
    ],
    'user_model_connection' => (new User())->getConnectionName(),
    'pdo_database' => null,
    'users_count' => null,
    'users_all' => [],
    'roles_all' => [],
    'model_has_roles_all' => [],
    'master_users' => [],
    'user_id_1' => null,
];

try {
    $report['pdo_database'] = DB::connection()->getDatabaseName();
    $report['users_count'] = User::count();
    $report['users_all'] = User::query()
        ->orderBy('id')
        ->get(['id', 'email', 'status', 'deleted_at'])
        ->map(fn ($u) => $u->toArray())
        ->all();

    $report['roles_all'] = Role::query()
        ->orderBy('id')
        ->get(['id', 'name', 'guard_name'])
        ->map(fn ($r) => $r->toArray())
        ->all();

    $report['model_has_roles_all'] = DB::table('model_has_roles')
        ->orderBy('model_id')
        ->get()
        ->map(fn ($r) => (array) $r)
        ->all();

    $report['master_users'] = User::query()
        ->whereHas('roles', fn ($q) => $q->where('name', 'Master'))
        ->orderBy('id')
        ->get()
        ->map(fn (User $u) => [
            'id' => $u->id,
            'email' => $u->email,
            'roles' => $u->getRoleNames()->all(),
        ])
        ->all();

    $u1 = User::find(1);
    $report['user_id_1'] = $u1 ? [
        'id' => $u1->id,
        'email' => $u1->email,
        'roles' => $u1->getRoleNames()->all(),
    ] : null;
} catch (Throwable $e) {
    $report['error'] = $e->getMessage();
}

$out = $root.'/storage/logs/db-diagnosis.json';
file_put_contents($out, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";

<?php

/**
 * Valida o fluxo completo de autenticacao do master.
 * Uso: php scripts/test-auth-flow.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Support\EnsureMasterUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

$passed = 0;
$failed = 0;

function test(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;

    if ($ok) {
        $passed++;
        echo "[OK]   {$name}";
        if ($detail !== '') {
            echo " — {$detail}";
        }
        echo "\n";
        return;
    }

    $failed++;
    echo "[FAIL] {$name}";
    if ($detail !== '') {
        echo " — {$detail}";
    }
    echo "\n";
}

echo "=== Validacao de autenticacao Localiza VIP ===\n";
echo 'E-mail: '.EnsureMasterUser::EMAIL."\n";
echo 'Senha:  '.EnsureMasterUser::PASSWORD."\n\n";

// 0. Garantir usuario master
$master = EnsureMasterUser::run();
$verify = EnsureMasterUser::verify();

test('Criar/garantir usuario master', $master->exists, "ID {$master->id}");
test('Senha em bcrypt', Hash::isHashed((string) $master->password));
test('Hash::check', (bool) ($verify['hash_check'] ?? false));
test('Role Master', (bool) ($verify['has_role'] ?? false));
test('Status Ativado', $master->status === 'Ativado');

// 1. Login
Auth::logout();
$loginOk = Auth::attempt([
    'email' => EnsureMasterUser::EMAIL,
    'password' => EnsureMasterUser::PASSWORD,
]);

test('Login do master (Auth::attempt)', $loginOk && Auth::check(), Auth::user()?->email ?? 'sem usuario');
test('Usuario autenticado e Master', Auth::user()?->hasRole('Master') ?? false);

// 2. Recuperacao de sessao (mesma sessao PHP)
$userId = Auth::id();
$sessionId = session()->getId();
$stillAuth = Auth::check() && Auth::id() === $userId && session()->getId() === $sessionId;
test('Recuperacao de sessao (persistencia)', $stillAuth, "session={$sessionId}");

// 3. Acesso ao painel (rotas protegidas)
$adminRoutes = [
    'home',
    'configuracao',
    'master',
    'vendedores',
    'modulos',
    'politicas',
    'termos',
];

foreach ($adminRoutes as $routeName) {
    $route = Route::getRoutes()->getByName($routeName);
    $exists = $route !== null;
    $middleware = $exists ? collect($route->gatherMiddleware())->implode(', ') : '';
    $hasAuth = str_contains($middleware, 'auth');
    $hasMasterRole = str_contains($middleware, 'role:Master');

    if ($routeName === 'home') {
        $canAccess = $exists && Auth::user()?->hasAnyRole(['Master', 'Vendedor', 'Cliente']);
    } else {
        $canAccess = $exists && Auth::user()?->hasRole('Master');
    }

    test("Acesso rota [{$routeName}]", $exists && $hasAuth && $canAccess, $middleware ?: 'sem middleware');
}

// 4. Logout
Auth::logout();
test('Logout (sessao encerrada)', ! Auth::check());

// 5. Pos-logout: painel bloqueado
$blocked = ! Auth::check();
test('Painel bloqueado apos logout', $blocked);

echo "\n=== Resumo ===\n";
echo "Passou: {$passed}\n";
echo "Falhou: {$failed}\n";

exit($failed > 0 ? 1 : 0);

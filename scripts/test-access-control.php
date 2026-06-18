<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Support\ControleAcesso;
use Carbon\Carbon;

echo "=== Teste ControleAcesso ===\n\n";

$cliente = User::whereHas('roles', fn ($q) => $q->where('name', 'Cliente'))->first();
$vendedor = User::whereHas('roles', fn ($q) => $q->where('name', 'Vendedor'))->first();

if ($cliente) {
    $cliente->data_vencimento = Carbon::now()->addDays(10)->format('Y-m-d H:i');
    $cliente->status = 'Ativado';
    $cliente->save();
    $msg = ControleAcesso::mensagemBloqueio($cliente->fresh(['roles']));
    echo $msg === null
        ? "[OK] Cliente ativo com vencimento futuro liberado\n"
        : "[FALHA] Cliente ativo bloqueado: {$msg}\n";

    $cliente->data_vencimento = Carbon::now()->subDay()->format('Y-m-d H:i');
    $cliente->status = 'Ativado';
    $cliente->save();
    $msg = ControleAcesso::mensagemBloqueio($cliente->fresh(['roles']));
    echo $msg === ControleAcesso::MENSAGEM_EXPIRADO
        ? "[OK] Cliente vencido bloqueado com mensagem correta\n"
        : "[FALHA] Cliente vencido: {$msg}\n";
    echo "[INFO] Status cliente após vencido: {$cliente->fresh()->status}\n";
}

if ($vendedor) {
    $vendedor->data_vencimento = Carbon::now()->addDays(5)->format('Y-m-d H:i');
    $vendedor->status_vendedor = 'Ativado';
    $vendedor->save();
    $msg = ControleAcesso::mensagemBloqueio($vendedor->fresh(['roles']));
    echo $msg === null
        ? "[OK] Vendedor ativo com vencimento futuro liberado\n"
        : "[FALHA] Vendedor ativo bloqueado: {$msg}\n";

    $vendedor->data_vencimento = Carbon::now()->subHours(2)->format('Y-m-d H:i');
    $vendedor->status_vendedor = 'Ativado';
    $vendedor->save();
    $msg = ControleAcesso::mensagemBloqueio($vendedor->fresh(['roles']));
    echo $msg === ControleAcesso::MENSAGEM_EXPIRADO
        ? "[OK] Vendedor vencido bloqueado com mensagem correta\n"
        : "[FALHA] Vendedor vencido: {$msg}\n";
    echo "[INFO] Status vendedor após vencido: {$vendedor->fresh()->status_vendedor}\n";
}

$renovado = ControleAcesso::renovarVencimento(
    $cliente ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Cliente'))->first(),
    30
);

if ($renovado) {
    $esperado = Carbon::now()->addDays(30)->format('Y-m-d H');
    $obtido = Carbon::parse($renovado->data_vencimento)->format('Y-m-d H');
    echo $obtido === $esperado
        ? "[OK] Renovação de 30 dias aplicada\n"
        : "[INFO] Renovação aplicada para: {$renovado->data_vencimento}\n";
    echo "[INFO] Status após renovação: {$renovado->status}\n";
}

echo "\n=== Fim dos testes ===\n";

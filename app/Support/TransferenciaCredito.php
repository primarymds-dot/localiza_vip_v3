<?php

namespace App\Support;

use App\Models\Historico_transferencia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class TransferenciaCredito
{
    public static function executar(User $origem, string $identificadorDestino, float $valor, string $roleOrigem): void
    {
        if ($valor <= 0) {
            throw new InvalidArgumentException('A quantidade de créditos deve ser maior que zero.');
        }

        if (! Schema::hasTable('historico_transferencias')) {
            throw new InvalidArgumentException(
                'Histórico de transferências não configurado. Execute: php artisan migrate'
            );
        }

        DB::transaction(function () use ($origem, $identificadorDestino, $valor, $roleOrigem) {
            $destino = self::resolverDestino($identificadorDestino);

            if (! $destino) {
                throw new InvalidArgumentException('Destinatário não encontrado. Informe o e-mail ou @usuário correto.');
            }

            $destino->loadMissing('roles');
            $origem->loadMissing('roles');

            if ($destino->id === $origem->id) {
                throw new InvalidArgumentException('Não é possível enviar créditos para si mesmo.');
            }

            $roleDestino = $destino->roles->first()?->name;

            if ($roleOrigem === 'Master') {
                if (! in_array($roleDestino, ['Vendedor', 'Cliente'], true)) {
                    throw new InvalidArgumentException('O Master só pode enviar créditos para Vendedores ou Clientes.');
                }

                self::creditarDoMaster($origem, $destino, $valor, self::resolverTipo($roleOrigem, $roleDestino));

                return;
            }

            if ($roleOrigem === 'Vendedor') {
                if ($roleDestino !== 'Cliente') {
                    throw new InvalidArgumentException('O Vendedor só pode enviar créditos para Clientes.');
                }

                if ((int) $destino->vendedor_id !== (int) $origem->id) {
                    throw new InvalidArgumentException('Este cliente não pertence ao seu cadastro.');
                }
            } else {
                throw new InvalidArgumentException('Perfil sem permissão para enviar créditos.');
            }

            $tipo = self::resolverTipo($roleOrigem, $roleDestino);

            $origemAtualizado = User::lockForUpdate()->find($origem->id);
            $destinoAtualizado = User::lockForUpdate()->find($destino->id);

            $saldoOrigemAntes = (float) $origemAtualizado->saldo;
            $saldoDestinoAntes = (float) $destinoAtualizado->saldo;

            if ($roleOrigem === 'Vendedor') {
                if ($saldoOrigemAntes < $valor) {
                    throw new InvalidArgumentException('Saldo insuficiente para realizar a transferência.');
                }

                $origemAtualizado->saldo = $saldoOrigemAntes - $valor;
                $origemAtualizado->save();
            }

            $destinoAtualizado->saldo = $saldoDestinoAntes + $valor;
            $destinoAtualizado->save();

            $saldoOrigemDepois = $roleOrigem === 'Master' ? null : (float) $origemAtualizado->fresh()->saldo;
            $saldoDestinoDepois = (float) $destinoAtualizado->fresh()->saldo;

            self::garantirLoginUsuario($destinoAtualizado->fresh());
            self::registrarHistorico(
                $origem->id,
                $destino->id,
                $valor,
                $tipo,
                $destinoAtualizado,
                $roleOrigem === 'Master',
                $saldoOrigemAntes,
                $saldoOrigemDepois,
                $saldoDestinoAntes,
                $saldoDestinoDepois
            );
        });
    }

    public static function creditarDoMaster(
        User $master,
        User $destino,
        float $valor,
        ?string $tipo = null
    ): void {
        if ($valor <= 0) {
            return;
        }

        if (! Schema::hasTable('historico_transferencias')) {
            throw new InvalidArgumentException(
                'Histórico de transferências não configurado. Execute: php artisan migrate'
            );
        }

        DB::transaction(function () use ($master, $destino, $valor, $tipo) {
            $destinoAtualizado = User::lockForUpdate()->find($destino->id);

            if (! $destinoAtualizado) {
                throw new InvalidArgumentException('Destinatário não encontrado para repasse de plano.');
            }

            $saldoDestinoAntes = (float) $destinoAtualizado->saldo;
            $destinoAtualizado->saldo = $saldoDestinoAntes + $valor;
            $destinoAtualizado->save();

            $destinoAtualizado = $destinoAtualizado->fresh();
            self::garantirLoginUsuario($destinoAtualizado);

            $tipo ??= $destinoAtualizado->hasRole('Vendedor') ? 'MASTER_VENDEDOR' : 'MASTER_CLIENTE';

            self::registrarHistorico(
                $master->id,
                $destinoAtualizado->id,
                $valor,
                $tipo,
                $destinoAtualizado,
                true,
                null,
                null,
                $saldoDestinoAntes,
                (float) $destinoAtualizado->saldo
            );
        });
    }

    private static function registrarHistorico(
        int $origemId,
        int $destinoId,
        float $valor,
        ?string $tipo,
        User $destinoAtualizado,
        bool $origemMaster,
        ?float $saldoOrigemAntes,
        ?float $saldoOrigemDepois,
        float $saldoDestinoAntes,
        float $saldoDestinoDepois
    ): void {
        $registro = [
            'origem_id' => $origemId,
            'destino_id' => $destinoId,
            'valor' => $valor,
            'data' => now(),
        ];

        if (Schema::hasColumn('historico_transferencias', 'tipo')) {
            $loginDestino = $destinoAtualizado->login ?: strstr((string) $destinoAtualizado->email, '@', true);

            $registro = array_merge($registro, [
                'tipo' => $tipo,
                'destino_email' => $destinoAtualizado->email,
                'destino_login' => $loginDestino ? strtolower($loginDestino) : null,
                'saldo_origem_antes' => $origemMaster ? null : $saldoOrigemAntes,
                'saldo_origem_depois' => $origemMaster ? null : $saldoOrigemDepois,
                'saldo_destino_antes' => $saldoDestinoAntes,
                'saldo_destino_depois' => $saldoDestinoDepois,
            ]);
        }

        Historico_transferencia::create($registro);
    }

    public static function resolverTipo(string $roleOrigem, ?string $roleDestino): ?string
    {
        if ($roleOrigem === 'Master' && $roleDestino === 'Vendedor') {
            return 'MASTER_VENDEDOR';
        }

        if ($roleOrigem === 'Master' && $roleDestino === 'Cliente') {
            return 'MASTER_CLIENTE';
        }

        if ($roleOrigem === 'Vendedor' && $roleDestino === 'Cliente') {
            return 'VENDEDOR_CLIENTE';
        }

        return null;
    }

    public static function resolverDestino(string $identificador): ?User
    {
        $identificador = trim($identificador);

        if ($identificador === '') {
            return null;
        }

        if (str_starts_with($identificador, '@')) {
            $login = ltrim($identificador, '@');

            return User::query()
                ->where('login', $login)
                ->orWhere('email', 'like', $login . '@%')
                ->first();
        }

        if (filter_var($identificador, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', strtolower($identificador))->first();
        }

        return User::where('login', $identificador)->first();
    }

    public static function garantirLoginUsuario(User $user): void
    {
        if ($user->login || ! $user->email) {
            return;
        }

        $login = strstr($user->email, '@', true);

        if (! $login) {
            return;
        }

        $user->login = strtolower($login);
        $user->save();
    }
}

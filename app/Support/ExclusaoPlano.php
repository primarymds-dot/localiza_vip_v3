<?php

namespace App\Support;

use App\Models\Estoque_plano;
use App\Models\Historico_estoque_plano;
use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ExclusaoPlano
{
    public const MENSAGEM_BLOQUEIO = 'Este plano não pode ser excluído porque possui unidades em estoque ou está vinculado a outros registros.';

    public static function possuiVinculos(int $planoId): bool
    {
        if ($planoId <= 0) {
            return false;
        }

        if (Schema::hasTable('estoque_planos')
            && Estoque_plano::query()->where('plano_id', $planoId)->exists()) {
            return true;
        }

        if (Schema::hasTable('historico_estoque_planos')
            && Historico_estoque_plano::query()->where('plano_id', $planoId)->exists()) {
            return true;
        }

        if (Schema::hasTable('pedidos')
            && Schema::hasColumn('pedidos', 'plano_id')
            && Pedido::query()->where('plano_id', $planoId)->exists()) {
            return true;
        }

        if (Schema::hasTable('users')
            && Schema::hasColumn('users', 'plano_id')
            && User::query()->where('plano_id', $planoId)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * @return array{ok: bool, mensagem?: string}
     */
    public static function tentarExcluir(int $planoId): array
    {
        if (self::possuiVinculos($planoId)) {
            return ['ok' => false, 'mensagem' => self::MENSAGEM_BLOQUEIO];
        }

        try {
            $excluidos = Plano::destroy($planoId);

            if ($excluidos < 1) {
                return ['ok' => false, 'mensagem' => 'Plano não encontrado.'];
            }

            return ['ok' => true];
        } catch (QueryException $e) {
            Log::warning('plano.exclusao.falhou', [
                'plano_id' => $planoId,
                'erro' => $e->getMessage(),
            ]);

            return ['ok' => false, 'mensagem' => self::MENSAGEM_BLOQUEIO];
        } catch (\Throwable $e) {
            Log::warning('plano.exclusao.falhou', [
                'plano_id' => $planoId,
                'erro' => $e->getMessage(),
            ]);

            return ['ok' => false, 'mensagem' => self::MENSAGEM_BLOQUEIO];
        }
    }

    public static function inativar(int $planoId): bool
    {
        if ($planoId <= 0 || ! Schema::hasColumn('planos', 'ativo')) {
            return false;
        }

        return Plano::query()
            ->whereKey($planoId)
            ->update(['ativo' => false]) > 0;
    }
}

<?php

namespace App\Support;

use App\Models\Estoque_plano;
use App\Models\Historico_estoque_plano;
use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class EstoquePlano
{
    public static function disponivel(): bool
    {
        return Schema::hasTable('estoque_planos')
            && Schema::hasTable('historico_estoque_planos');
    }

    public static function garantirInfraestrutura(): void
    {
        EnsurePedidoPlanoColunas::garantir();
        EnsureEstoquePlanos::garantir();
    }

    public static function creditarCompra(
        int $vendedorId,
        int $planoId,
        ?int $pedidoId = null,
        int $quantidade = 1,
        string $tipo = 'COMPRA_MASTER'
    ): void {
        if ($quantidade <= 0 || ! self::disponivel()) {
            return;
        }

        DB::transaction(function () use ($vendedorId, $planoId, $pedidoId, $quantidade, $tipo) {
            $estoque = Estoque_plano::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['vendedor_id' => $vendedorId, 'plano_id' => $planoId],
                    ['quantidade' => 0]
                );

            $antes = (int) $estoque->quantidade;
            $estoque->quantidade = $antes + $quantidade;
            $estoque->save();

            Historico_estoque_plano::create([
                'vendedor_id' => $vendedorId,
                'plano_id' => $planoId,
                'pedido_id' => $pedidoId,
                'tipo' => $tipo,
                'delta' => $quantidade,
                'quantidade_antes' => $antes,
                'quantidade_depois' => (int) $estoque->quantidade,
                'data' => now(),
            ]);
        });
    }

    public static function venderParaCliente(User $vendedor, Plano $plano, User $cliente): void
    {
        self::garantirInfraestrutura();

        if (! self::disponivel()) {
            throw new InvalidArgumentException('Estoque de planos indisponível.');
        }

        AutorizacaoRecurso::exigirAplicacaoPlanoEstoque($cliente, (int) $plano->id);

        if ((int) $plano->periodo <= 0) {
            throw new InvalidArgumentException('Plano sem duração configurada.');
        }

        DB::transaction(function () use ($vendedor, $plano, $cliente) {
            $estoque = Estoque_plano::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['vendedor_id' => $vendedor->id, 'plano_id' => $plano->id],
                    ['quantidade' => 0]
                );

            $antes = (int) $estoque->quantidade;

            if ($antes < 1) {
                throw new InvalidArgumentException('Estoque insuficiente para este plano.');
            }

            $estoque->quantidade = $antes - 1;
            $estoque->save();

            $clienteAtualizado = User::lockForUpdate()->find($cliente->id);

            ControleAcesso::renovarVencimento($clienteAtualizado, (int) $plano->periodo);

            if (Schema::hasColumn('users', 'plano_id')) {
                $clienteAtualizado->plano_id = $plano->id;
                $clienteAtualizado->save();
            }

            Historico_estoque_plano::create([
                'vendedor_id' => $vendedor->id,
                'plano_id' => $plano->id,
                'cliente_id' => $cliente->id,
                'tipo' => 'VENDA_CLIENTE',
                'delta' => -1,
                'quantidade_antes' => $antes,
                'quantidade_depois' => (int) $estoque->quantidade,
                'data' => now(),
            ]);
        });
    }

    /**
     * @return Collection<int, Estoque_plano>
     */
    public static function planosComEstoque(int $vendedorId): Collection
    {
        if (! self::disponivel()) {
            return collect();
        }

        return Estoque_plano::query()
            ->with('plano')
            ->where('vendedor_id', $vendedorId)
            ->where('quantidade', '>', 0)
            ->get()
            ->sortBy(fn (Estoque_plano $item) => $item->plano?->ordem ?? $item->plano_id)
            ->values();
    }

    public static function quantidade(int $vendedorId, int $planoId): int
    {
        if (! self::disponivel()) {
            return 0;
        }

        return (int) Estoque_plano::query()
            ->where('vendedor_id', $vendedorId)
            ->where('plano_id', $planoId)
            ->value('quantidade');
    }

    public static function creditarPedidoAprovado(Pedido $pedido): void
    {
        if (! $pedido->vendedor_id || ! self::disponivel()) {
            return;
        }

        $planoId = $pedido->plano_id ?: Plano::query()
            ->where('periodo', $pedido->periodo)
            ->orderBy('ordem')
            ->value('id');

        if (! $planoId) {
            return;
        }

        if (Historico_estoque_plano::query()->where('pedido_id', $pedido->id)->exists()) {
            return;
        }

        self::creditarCompra((int) $pedido->vendedor_id, (int) $planoId, $pedido->id);
    }
}

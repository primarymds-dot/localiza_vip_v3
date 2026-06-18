<?php

namespace App\Support;

use App\Models\Historico_consulta;
use App\Models\Historico_transferencia;
use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class RepassePlanos
{
    /**
     * @return array<int, array{
     *     saldo: float,
     *     clientes: int,
     *     creditos_recebidos: float,
     *     creditos_distribuidos: float,
     *     creditos_utilizados: float
     * }>
     */
    public static function resumosPorVendedores(array $vendedorIds): array
    {
        if ($vendedorIds === []) {
            return [];
        }

        $saldos = User::query()
            ->whereIn('id', $vendedorIds)
            ->pluck('saldo', 'id');

        $clientesPorVendedor = User::query()
            ->whereIn('vendedor_id', $vendedorIds)
            ->whereRelation('roles', 'name', 'Cliente')
            ->selectRaw('vendedor_id, COUNT(*) as total')
            ->groupBy('vendedor_id')
            ->pluck('total', 'vendedor_id');

        $recebidos = Historico_transferencia::query()
            ->whereIn('destino_id', $vendedorIds)
            ->where('tipo', 'MASTER_VENDEDOR')
            ->selectRaw('destino_id, SUM(valor) as total')
            ->groupBy('destino_id')
            ->pluck('total', 'destino_id');

        $distribuidos = Historico_transferencia::query()
            ->whereIn('origem_id', $vendedorIds)
            ->where('tipo', 'VENDEDOR_CLIENTE')
            ->selectRaw('origem_id, SUM(valor) as total')
            ->groupBy('origem_id')
            ->pluck('total', 'origem_id');

        $mapaClientesPorVendedor = [];
        foreach (User::query()
            ->whereIn('vendedor_id', $vendedorIds)
            ->whereRelation('roles', 'name', 'Cliente')
            ->get(['id', 'vendedor_id']) as $cliente) {
            $mapaClientesPorVendedor[(int) $cliente->vendedor_id][] = (int) $cliente->id;
        }

        $utilizadosPorVendedor = [];
        foreach ($mapaClientesPorVendedor as $vendedorId => $idsClientes) {
            $utilizadosPorVendedor[$vendedorId] = (float) Historico_consulta::query()
                ->whereIn('consultante_id', $idsClientes)
                ->where(function ($query) {
                    $query->where('status', 'Sucesso')
                        ->orWhere(function ($sub) {
                            $sub->whereNull('status')
                                ->where('mensagem', 'Sucesso');
                        });
                })
                ->sum('valor');
        }

        $resumos = [];
        foreach ($vendedorIds as $vendedorId) {
            $resumos[$vendedorId] = [
                'saldo' => (float) ($saldos[$vendedorId] ?? 0),
                'clientes' => (int) ($clientesPorVendedor[$vendedorId] ?? 0),
                'creditos_recebidos' => (float) ($recebidos[$vendedorId] ?? 0),
                'creditos_distribuidos' => (float) ($distribuidos[$vendedorId] ?? 0),
                'creditos_utilizados' => (float) ($utilizadosPorVendedor[$vendedorId] ?? 0),
            ];
        }

        return $resumos;
    }

    public static function resumoVendedor(int $vendedorId): array
    {
        return self::resumosPorVendedores([$vendedorId])[$vendedorId] ?? [
            'saldo' => 0.0,
            'clientes' => 0,
            'creditos_recebidos' => 0.0,
            'creditos_distribuidos' => 0.0,
            'creditos_utilizados' => 0.0,
        ];
    }

    public static function liberarCreditoPlano(User $master, User $vendedor, float $valor): void
    {
        if ($valor <= 0) {
            return;
        }

        TransferenciaCredito::creditarDoMaster($master, $vendedor, $valor, 'MASTER_VENDEDOR');
    }

    public static function processarPagamentoPedido(Pedido $pedido, ?User $master = null): void
    {
        $vendedor = User::find($pedido->vendedor_id);

        if (! $vendedor) {
            return;
        }

        $master ??= self::masterSistema();

        if ((float) $pedido->valor > 0) {
            self::liberarCreditoPlano($master, $vendedor, (float) $pedido->valor);
        }

        if ($pedido->periodo > 0) {
            ControleAcesso::renovarVencimento($vendedor, (int) $pedido->periodo);

            if (Schema::hasColumn('users', 'plano_id')) {
                $planoId = $pedido->plano_id ?: Plano::query()
                    ->where('valor', $pedido->valor)
                    ->orderByDesc('periodo')
                    ->value('id');

                if ($planoId) {
                    $vendedor->plano_id = $planoId;
                    $vendedor->save();
                }
            }
        }

        EstoquePlano::creditarPedidoAprovado($pedido);
    }

    public static function masterSistema(): User
    {
        return User::role('Master')->orderBy('id')->firstOrFail();
    }
}

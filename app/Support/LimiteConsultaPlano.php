<?php

namespace App\Support;

use App\Models\Historico_consulta;
use App\Models\Modulo;
use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class LimiteConsultaPlano
{
    public const MENSAGEM_LIMITE = 'Limite diário de consultas atingido. Novas consultas estarão disponíveis após a renovação diária.';

    /**
     * Verifica o limite diário do plano recorrente por período (painel).
     * Não se aplica a módulos pré-pagos nem a perfis isentos.
     */
    public static function verificar(User $user, Modulo $modulo, ?string $role = null): ?string
    {
        if ($role === 'Master' || CobrancaConsultaModulo::ehPrePago($modulo)) {
            return null;
        }

        $plano = self::planoAtivo($user, $role);

        if (! $plano) {
            return null;
        }

        $limite = self::limiteDiario($plano);

        if ($limite < 1) {
            return null;
        }

        if (self::contagemHoje((int) $user->id) >= $limite) {
            return self::MENSAGEM_LIMITE;
        }

        return null;
    }

    /**
     * @return array{
     *     ativo: bool,
     *     usado: int,
     *     limite: int,
     *     ilimitado: bool,
     *     limite_atingido: bool,
     *     plano_nome: string|null
     * }
     */
    public static function resumoUso(User $user, ?string $role = null): array
    {
        $plano = self::planoAtivo($user, $role);
        $limite = $plano ? self::limiteDiario($plano) : 0;
        $usado = $plano && $limite > 0 ? self::contagemHoje((int) $user->id) : 0;

        return [
            'ativo' => $plano !== null && $limite > 0,
            'usado' => $usado,
            'limite' => $limite,
            'ilimitado' => $limite < 1,
            'limite_atingido' => $limite > 0 && $usado >= $limite,
            'plano_nome' => $plano?->nome,
        ];
    }

    public static function limiteDiario(Plano $plano): int
    {
        if (! Schema::hasColumn('planos', 'limite_consultas_diario')) {
            return 0;
        }

        return max(0, (int) ($plano->limite_consultas_diario ?? 0));
    }

    public static function planoAtivo(User $user, ?string $role = null): ?Plano
    {
        $role ??= $user->roles->first()?->name;

        if (! ControleAcesso::roleSujeitaVencimento($role)) {
            return null;
        }

        if (ControleAcesso::estaVencido($user) || ControleAcesso::semVencimentoConfigurado($user, $role)) {
            return null;
        }

        $plano = self::resolverPlano($user, $role);

        if (! $plano || (int) $plano->periodo <= 0) {
            return null;
        }

        return $plano;
    }

    public static function contagemHoje(int $consultanteId): int
    {
        $modulosPlano = self::nomesModulosInclusosNoPlano();

        if ($modulosPlano === []) {
            return 0;
        }

        $query = self::queryBase($consultanteId)
            ->whereIn('modulo', $modulosPlano);

        self::aplicarFiltroDia($query);

        return $query->count();
    }

    /**
     * @return list<string>
     */
    private static function nomesModulosInclusosNoPlano(): array
    {
        return Modulo::query()
            ->get()
            ->reject(fn (Modulo $modulo) => CobrancaConsultaModulo::ehPrePago($modulo))
            ->pluck('nome')
            ->map(fn ($nome) => (string) $nome)
            ->values()
            ->all();
    }

    private static function resolverPlano(User $user, string $role): ?Plano
    {
        if (Schema::hasColumn('users', 'plano_id') && $user->plano_id) {
            return Plano::query()->find($user->plano_id);
        }

        $pedido = self::pedidoReferencia($user, $role);

        if (! $pedido) {
            return null;
        }

        if (Schema::hasColumn('pedidos', 'plano_id') && $pedido->plano_id) {
            return Plano::query()->find($pedido->plano_id);
        }

        return Plano::query()
            ->where('valor', $pedido->valor)
            ->orderByDesc('periodo')
            ->first();
    }

    private static function pedidoReferencia(User $user, string $role): ?Pedido
    {
        $query = Pedido::query()
            ->where('status', 'Aprovado')
            ->where('periodo', '>', 0)
            ->orderByDesc('data_ativacao')
            ->orderByDesc('id');

        if ($role === 'Cliente') {
            return $query
                ->where('cliente_utilizado_id', $user->id)
                ->first();
        }

        return $query
            ->where('vendedor_id', $user->id)
            ->first();
    }

    private static function aplicarFiltroDia(Builder $query): void
    {
        $inicio = self::agora()->copy()->startOfDay();
        $fim = self::agora()->copy()->endOfDay();

        $query->whereBetween('data', [$inicio, $fim]);
    }

    private static function agora(): Carbon
    {
        return Carbon::now(config('app.timezone'));
    }

    private static function queryBase(int $consultanteId): Builder
    {
        return Historico_consulta::query()
            ->where('consultante_id', $consultanteId)
            ->where(function (Builder $query) {
                $query->where('painel_ou_api', 'Painel')
                    ->orWhereNull('painel_ou_api');
            })
            ->where(function (Builder $query) {
                $query->where('status', 'Sucesso')
                    ->orWhere(function (Builder $sub) {
                        $sub->whereNull('status')
                            ->where('mensagem', 'Sucesso');
                    });
            });
    }
}

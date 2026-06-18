<?php

namespace App\Support;

use App\Models\Historico_consulta;
use App\Models\Modulo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LimiteConsultaModulo
{
    /**
     * Verifica se o usuário pode consultar o módulo no painel.
     * Retorna mensagem de bloqueio ou null se permitido.
     */
    public static function verificar(Modulo $modulo, int $consultanteId, ?string $role = null): ?string
    {
        if ($role === 'Master') {
            return null;
        }

        $limiteDiario = (int) $modulo->qtd_diaria;
        $limiteMensal = (int) ($modulo->qtd_mensal ?? 0);

        if ($limiteDiario > 0) {
            $usadasHoje = self::contagemPeriodo($consultanteId, (string) $modulo->nome, 'dia');

            if ($usadasHoje >= $limiteDiario) {
                return 'Você atingiu o limite diário de consultas para o módulo '
                    . strtoupper((string) $modulo->nome)
                    . '. O limite será renovado automaticamente após 00:00 ou contate o administrador.';
            }
        }

        if ($limiteMensal > 0) {
            $usadasMes = self::contagemPeriodo($consultanteId, (string) $modulo->nome, 'mes');

            if ($usadasMes >= $limiteMensal) {
                return 'Você atingiu o limite mensal de consultas para o módulo '
                    . strtoupper((string) $modulo->nome)
                    . '. O limite será renovado no próximo ciclo mensal ou contate o administrador.';
            }
        }

        return null;
    }

    /**
     * @return array{diario: array{usado: int, limite: int, ilimitado: bool}, mensal: array{usado: int, limite: int, ilimitado: bool}}
     */
    public static function resumoUso(Modulo $modulo, int $consultanteId): array
    {
        $limiteDiario = (int) $modulo->qtd_diaria;
        $limiteMensal = (int) ($modulo->qtd_mensal ?? 0);

        return [
            'diario' => [
                'usado' => self::contagemPeriodo($consultanteId, (string) $modulo->nome, 'dia'),
                'limite' => $limiteDiario,
                'ilimitado' => $limiteDiario < 1,
            ],
            'mensal' => [
                'usado' => self::contagemPeriodo($consultanteId, (string) $modulo->nome, 'mes'),
                'limite' => $limiteMensal,
                'ilimitado' => $limiteMensal < 1,
            ],
        ];
    }

    private static function contagemPeriodo(int $consultanteId, string $modulo, string $periodo): int
    {
        $query = self::queryBase($consultanteId, $modulo);

        if ($periodo === 'dia') {
            self::aplicarFiltroDia($query);
        } else {
            self::aplicarFiltroMes($query);
        }

        return $query->count();
    }

    /**
     * Contagem diária: apenas consultas do dia corrente (timezone da aplicação).
     * Renova automaticamente após 00:00 — não há contador persistente a zerar.
     */
    private static function aplicarFiltroDia(Builder $query): void
    {
        $inicio = self::agora()->copy()->startOfDay();
        $fim = self::agora()->copy()->endOfDay();

        $query->whereBetween('data', [$inicio, $fim]);
    }

    /**
     * Contagem mensal: ciclo por mês calendário (inalterado).
     */
    private static function aplicarFiltroMes(Builder $query): void
    {
        $agora = self::agora();

        $query->whereYear('data', $agora->year)
            ->whereMonth('data', $agora->month);
    }

    private static function agora(): Carbon
    {
        return Carbon::now(config('app.timezone'));
    }

    private static function queryBase(int $consultanteId, string $modulo): Builder
    {
        return Historico_consulta::query()
            ->where('consultante_id', $consultanteId)
            ->where('modulo', $modulo)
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

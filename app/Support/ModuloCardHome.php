<?php

namespace App\Support;

use App\Models\Modulo;
use App\Models\User;

class ModuloCardHome
{
    /**
     * Perfis com visualização completa dos cards (sem isenção de limite na interface).
     * Master permanece isento de bloqueio; demais perfis seguem as regras de consumo.
     */
    private const ROLES_ISENTOS_BLOQUEIO = ['Master'];

    /**
     * @return array{
     *     isento: bool,
     *     clicavel: bool,
     *     limite_atingido: bool,
     *     status_label: string,
     *     tipo_label: string,
     *     tipo_badge: string,
     *     tipo_badge_class: string,
     *     prepago: bool,
     *     custo_label: string|null,
     *     tem_limite: bool,
     *     limite_configurado: string|null,
     *     consumo_label: string|null,
     *     restantes_label: string|null,
     *     exibir_stats: bool,
     *     sem_acesso_plano: bool
     * }
     */
    public static function dados(Modulo $modulo, ?User $user, ?string $role = null): array
    {
        $isento = self::roleIsento($role);
        $prepago = CobrancaConsultaModulo::ehPrePago($modulo);
        $custo = CobrancaConsultaModulo::custoCreditos($modulo);
        $tipoBadge = $prepago ? 'PRÉ-PAGO' : 'PLANO';
        $tipoBadgeClass = $prepago ? 'prepago' : 'plano';

        $custoLabel = null;

        if ($prepago && $custo > 0) {
            $custoFormatado = rtrim(rtrim(number_format($custo, 2, ',', '.'), '0'), ',');
            $custoLabel = "{$custoFormatado} créditos por consulta";
        }

        $base = [
            'isento' => $isento,
            'clicavel' => ! $modulo->estaEmManutencao(),
            'limite_atingido' => false,
            'sem_acesso_plano' => false,
            'status_label' => 'Ativo',
            'tipo_label' => $tipoBadge,
            'tipo_badge' => $tipoBadge,
            'tipo_badge_class' => $tipoBadgeClass,
            'prepago' => $prepago,
            'custo_label' => $custoLabel,
            'tem_limite' => false,
            'limite_configurado' => null,
            'consumo_label' => null,
            'restantes_label' => null,
            'exibir_stats' => true,
        ];

        if ($user) {
            self::aplicarConsumo($base, $modulo, $user, $role, $isento);
            self::aplicarAcessoPlano($base, $modulo, $user, $role, $isento);
        }

        $base['status_label'] = self::statusLabel($modulo, $base['limite_atingido'], $base['sem_acesso_plano']);

        if ($modulo->estaEmManutencao()) {
            $base['clicavel'] = false;
        } elseif ($base['sem_acesso_plano'] && ! $isento) {
            $base['clicavel'] = false;
        } elseif ($isento) {
            $base['clicavel'] = true;
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $base
     */
    private static function aplicarConsumo(array &$base, Modulo $modulo, User $user, ?string $role, bool $isento): void
    {
        $consultanteId = (int) $user->id;
        $resumo = LimiteConsultaModulo::resumoUso($modulo, $consultanteId);
        $linhasLimite = [];
        $linhasConsumo = [];
        $linhasRestantes = [];

        if (! ($resumo['diario']['ilimitado'] ?? true)) {
            $usado = (int) $resumo['diario']['usado'];
            $limite = (int) $resumo['diario']['limite'];
            $restantes = max(0, $limite - $usado);

            $linhasLimite[] = "Diário: {$limite} consultas";
            $linhasConsumo[] = "Diário: {$usado}/{$limite}";

            if ($restantes > 0) {
                $linhasRestantes[] = "Diário: {$restantes} disponíveis";
            }

            if ($usado >= $limite) {
                $base['limite_atingido'] = true;

                if (! $isento) {
                    $base['clicavel'] = false;
                }
            }
        }

        if (! ($resumo['mensal']['ilimitado'] ?? true)) {
            $usado = (int) $resumo['mensal']['usado'];
            $limite = (int) $resumo['mensal']['limite'];
            $restantes = max(0, $limite - $usado);

            $linhasLimite[] = "Mensal: {$limite} consultas";
            $linhasConsumo[] = "Mensal: {$usado}/{$limite}";

            if ($restantes > 0) {
                $linhasRestantes[] = "Mensal: {$restantes} disponíveis";
            }

            if ($usado >= $limite) {
                $base['limite_atingido'] = true;

                if (! $isento) {
                    $base['clicavel'] = false;
                }
            }
        }

        if ($linhasLimite !== []) {
            $base['tem_limite'] = true;
            $base['limite_configurado'] = implode(' · ', $linhasLimite);
        }

        if ($linhasConsumo !== []) {
            $base['consumo_label'] = implode(' · ', $linhasConsumo) . ' consultas utilizadas';
        } elseif ((int) ($resumo['mensal']['usado'] ?? 0) > 0) {
            $base['consumo_label'] = (int) $resumo['mensal']['usado'] . ' consultas utilizadas';
        }

        if ($linhasRestantes !== [] && ! $base['limite_atingido']) {
            $base['restantes_label'] = implode(' · ', $linhasRestantes);
        }

        if (! $base['limite_atingido'] && self::consumoLimiteAtingido($modulo, $consultanteId)) {
            $base['limite_atingido'] = true;

            if (! $isento) {
                $base['clicavel'] = false;
            }
        }

        if (
            ! $base['prepago']
            && ! $isento
            && LimiteConsultaPlano::verificar($user, $modulo, $role) !== null
        ) {
            $base['limite_atingido'] = true;
            $base['clicavel'] = false;
        }
    }

    private static function consumoLimiteAtingido(Modulo $modulo, int $consultanteId): bool
    {
        $resumo = LimiteConsultaModulo::resumoUso($modulo, $consultanteId);

        if (! ($resumo['mensal']['ilimitado'] ?? true)
            && (int) $resumo['mensal']['usado'] >= (int) $resumo['mensal']['limite']) {
            return true;
        }

        if (! ($resumo['diario']['ilimitado'] ?? true)
            && (int) $resumo['diario']['usado'] >= (int) $resumo['diario']['limite']) {
            return true;
        }

        return false;
    }

    private static function statusLabel(Modulo $modulo, bool $limiteAtingido, bool $semAcessoPlano): string
    {
        if ($modulo->estaEmManutencao()) {
            return 'Em Manutenção';
        }

        if ($semAcessoPlano) {
            return 'Indisponível no plano';
        }

        if ($limiteAtingido) {
            return 'Limite Atingido';
        }

        return 'Ativo';
    }

    /**
     * @param  array<string, mixed>  $base
     */
    private static function aplicarAcessoPlano(array &$base, Modulo $modulo, User $user, ?string $role, bool $isento): void
    {
        if ($isento || $modulo->estaEmManutencao()) {
            return;
        }

        if (! AcessoModuloPlano::usuarioTemAcesso($user, $modulo, $role)) {
            $base['sem_acesso_plano'] = true;
            $base['clicavel'] = false;
        }
    }

    private static function roleIsento(?string $role): bool
    {
        return in_array($role, self::ROLES_ISENTOS_BLOQUEIO, true);
    }
}

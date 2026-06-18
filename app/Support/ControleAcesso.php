<?php

namespace App\Support;

use App\Models\Plano;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ControleAcesso
{
    public const MENSAGEM_EXPIRADO = 'Seu acesso expirou. Entre em contato com seu vendedor.';

    public const DIAS_PLANO_PADRAO = 30;

    public static function roleSujeitaVencimento(?string $role): bool
    {
        return in_array($role, ['Cliente', 'Vendedor'], true);
    }

    public static function estaVencido(User $user): bool
    {
        if (! $user->data_vencimento) {
            return false;
        }

        return Carbon::parse($user->data_vencimento)->lt(Carbon::now());
    }

    public static function semVencimentoConfigurado(User $user, ?string $role = null): bool
    {
        $role ??= $user->roles->first()?->name;

        return self::roleSujeitaVencimento($role) && ! $user->data_vencimento;
    }

    public static function desativarPorVencimento(User $user): void
    {
        $role = $user->roles->first()?->name;

        if ($role === 'Vendedor') {
            $user->status_vendedor = 'Desativado';
            $user->status = 'Desativado';
        }

        if ($role === 'Cliente') {
            $user->status = 'Desativado';
        }

        $user->save();
    }

    public static function ativarAcesso(User $user): void
    {
        $role = $user->roles->first()?->name;

        if ($role === 'Vendedor') {
            $user->status_vendedor = 'Ativado';
            $user->status = 'Ativado';
        }

        if ($role === 'Cliente') {
            $user->status = 'Ativado';
        }
    }

    public static function mensagemBloqueio(User $user): ?string
    {
        $user->loadMissing('roles');
        $role = $user->roles->first()?->name;

        if (! self::roleSujeitaVencimento($role)) {
            return null;
        }

        if (self::estaVencido($user)) {
            if (
                ($role === 'Vendedor' && $user->status_vendedor === 'Ativado')
                || ($role === 'Cliente' && $user->status === 'Ativado')
            ) {
                self::desativarPorVencimento($user);
            }

            return self::MENSAGEM_EXPIRADO;
        }

        if (self::semVencimentoConfigurado($user, $role)) {
            return self::MENSAGEM_EXPIRADO;
        }

        if ($role === 'Vendedor' && $user->status_vendedor !== 'Ativado') {
            return self::MENSAGEM_EXPIRADO;
        }

        if ($role === 'Cliente' && $user->status === 'Desativado') {
            return self::MENSAGEM_EXPIRADO;
        }

        return null;
    }

    public static function aplicarVencimentoNaAtivacao(array &$dados, ?int $dias = null): void
    {
        $dias ??= self::DIAS_PLANO_PADRAO;

        if (
            empty($dados['data_vencimento'])
            || Carbon::parse($dados['data_vencimento'])->lte(Carbon::now())
        ) {
            $dados['data_vencimento'] = Carbon::now()->addDays($dias)->format('Y-m-d H:i');
        }
    }

    public static function renovarVencimento(User $user, int $dias): User
    {
        $base = Carbon::now();

        if ($user->data_vencimento) {
            $vencimentoAtual = Carbon::parse($user->data_vencimento);

            if ($vencimentoAtual->gt($base)) {
                $base = $vencimentoAtual;
            }
        }

        $user->data_vencimento = $base->copy()->addDays($dias)->format('Y-m-d H:i');
        self::ativarAcesso($user);
        $user->save();

        return $user->fresh();
    }

    public static function diasPorValorPlano(float $valor): int
    {
        $plano = Plano::where('valor', $valor)->orderByDesc('periodo')->first();

        if ($plano && $plano->periodo > 0) {
            return (int) $plano->periodo;
        }

        return self::DIAS_PLANO_PADRAO;
    }

    public static function usuariosSujeitosAcesso(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['Cliente', 'Vendedor']))
            ->get();
    }

    /**
     * @return array{bloqueados: array<int, array<string, string>>, ja_bloqueados: array<int, array<string, string>>, ativos: array<int, array<string, string>>}
     */
    public static function auditarVencidos(): array
    {
        $bloqueados = [];
        $jaBloqueados = [];
        $ativos = [];

        foreach (self::usuariosSujeitosAcesso() as $usuario) {
            $usuario->loadMissing('roles');

            $registro = [
                'nome' => $usuario->nome,
                'email' => $usuario->email,
                'role' => $usuario->roles->first()?->name ?? '-',
                'vencimento' => $usuario->data_vencimento
                    ? Carbon::parse($usuario->data_vencimento)->format('d/m/Y H:i')
                    : '---',
            ];

            $vencido = self::estaVencido($usuario) || self::semVencimentoConfigurado($usuario);

            if ($vencido) {
                $estavaAtivo = ($registro['role'] === 'Vendedor' && $usuario->status_vendedor === 'Ativado')
                    || ($registro['role'] === 'Cliente' && $usuario->status === 'Ativado');

                self::desativarPorVencimento($usuario);

                if ($estavaAtivo) {
                    $bloqueados[] = $registro + ['motivo' => 'vencido'];
                } else {
                    $jaBloqueados[] = $registro + ['motivo' => 'vencido'];
                }

                continue;
            }

            $ativos[] = $registro;
        }

        return [
            'bloqueados' => $bloqueados,
            'ja_bloqueados' => $jaBloqueados,
            'ativos' => $ativos,
        ];
    }
}

<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class SessaoMaster
{
    public const CHAVE_SESSAO = 'master_sessao_iniciada_em';

    public static function iniciar(): void
    {
        session([self::CHAVE_SESSAO => now()->timestamp]);
    }

    public static function encerrar(): void
    {
        session()->forget(self::CHAVE_SESSAO);
    }

    public static function expirada(?User $user): bool
    {
        if (! $user || ! SenhaMaster::usuarioEhMaster($user)) {
            return false;
        }

        $inicio = session(self::CHAVE_SESSAO);

        if (! $inicio) {
            return false;
        }

        $minutos = (int) config('security.master_session_lifetime', 60);

        return Carbon::createFromTimestamp((int) $inicio)
            ->addMinutes($minutos)
            ->isPast();
    }

    public static function renovar(): void
    {
        if (session()->has(self::CHAVE_SESSAO)) {
            session([self::CHAVE_SESSAO => now()->timestamp]);
        }
    }

    public static function mensagemExpiracao(): string
    {
        return 'Sua sessão Master expirou por segurança. Faça login novamente.';
    }

    public static function finalizarSessaoAtual(): void
    {
        if ($user = Auth::user()) {
            SessaoUnica::invalidar($user);
        }

        Auth::logout();
        self::encerrar();
    }
}

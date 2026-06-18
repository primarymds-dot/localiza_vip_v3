<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SessaoUnica
{
    public const MENSAGEM_ENCERRADA = 'Sua sessão foi encerrada porque sua conta foi acessada em outro dispositivo.';

    public static function garantirColuna(): void
    {
        if (Schema::hasColumn('users', 'sessao_ativa_id')) {
            return;
        }

        Schema::table('users', function ($table) {
            $table->string('sessao_ativa_id', 100)->nullable()->after('remember_token');
        });
    }

    public static function registrar(User $user): void
    {
        self::garantirColuna();

        $token = Str::random(60);

        session(['sessao_unica_token' => $token]);

        $user->forceFill(['sessao_ativa_id' => $token])->save();
    }

    public static function invalidar(User $user): void
    {
        self::garantirColuna();

        $user->forceFill(['sessao_ativa_id' => null])->save();
    }

    public static function restaurarTokenNaSessao(User $user): void
    {
        if (! $user->sessao_ativa_id || session()->has('sessao_unica_token')) {
            return;
        }

        session(['sessao_unica_token' => $user->sessao_ativa_id]);
    }

    public static function sessaoInvalida(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        self::garantirColuna();

        if (! $user->sessao_ativa_id) {
            return false;
        }

        return session('sessao_unica_token') !== $user->sessao_ativa_id;
    }
}

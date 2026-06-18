<?php

namespace App\Support;

class NotificacaoGlobalSessao
{
    public const CHAVE = 'notificacao_global_fechada';

    public static function fechar(): void
    {
        session([self::CHAVE => true]);
    }

    public static function fechadaPeloUsuario(): bool
    {
        return (bool) session(self::CHAVE, false);
    }

    public static function limpar(): void
    {
        session()->forget(self::CHAVE);
    }
}

<?php

namespace App\Support;

use App\Models\Modulo;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class AcessoModuloPlano
{
    public const MENSAGEM_SEM_ACESSO = 'Este módulo não está disponível no seu plano atual. Entre em contato com seu vendedor para mais informações.';

    public static function usuarioTemAcesso(User $user, Modulo $modulo, ?string $role = null): bool
    {
        $role ??= $user->roles->first()?->name;

        if ($role === 'Master') {
            return true;
        }

        if (! Schema::hasTable('modulo_plano')) {
            return true;
        }

        $planoIdsVinculados = $modulo->planos()
            ->pluck('planos.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($planoIdsVinculados === []) {
            return true;
        }

        $planoAtivo = LimiteConsultaPlano::planoAtivo($user, $role);

        if (! $planoAtivo) {
            return false;
        }

        return in_array((int) $planoAtivo->id, $planoIdsVinculados, true);
    }

    public static function verificar(User $user, Modulo $modulo, ?string $role = null): ?string
    {
        if (self::usuarioTemAcesso($user, $modulo, $role)) {
            return null;
        }

        return self::MENSAGEM_SEM_ACESSO;
    }
}

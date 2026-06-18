<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesCatalog
{
    public const GUARD = 'web';

    /**
     * Roles esperadas pelo middleware, menu e cadastros do sistema.
     * Ordem legada dos IDs: 1=Master, 2=Vendedor, 3=Cliente, 4=API.
     */
    public const ROLES = [
        'Master',
        'Vendedor',
        'Cliente',
        'API',
    ];

    public const PERMISSIONS = [
        'home.access',
        'historico.access',
        'consulta.access',
        'pedidos.access',
        'pedido.access',
        'clientes.access',
        'planos.access',
        'vendedores.access',
        'clienteapi.access',
        'historicoapi.access',
        'master.access',
        'configuracao.access',
        'politicas.access',
        'termos.access',
        'modulos.access',
        'planos-master.access',
        'backup.access',
        'api.access',
    ];

    public const ROLE_PERMISSIONS = [
        'Master' => self::PERMISSIONS,
        'Vendedor' => [
            'home.access',
            'historico.access',
            'pedidos.access',
            'pedido.access',
            'clientes.access',
            'planos.access',
        ],
        'Cliente' => [
            'home.access',
            'historico.access',
            'consulta.access',
        ],
        'API' => [
            'api.access',
        ],
    ];

    public static function seed(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => self::GUARD,
            ]);
        }

        foreach (self::ROLES as $roleName) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => self::GUARD,
            ]);

            $permissions = self::ROLE_PERMISSIONS[$roleName] ?? [];
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function roleNames(): array
    {
        return self::ROLES;
    }
}

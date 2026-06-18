<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MasterRoleAccess
{
    public const MASTER_EMAIL = 'master@gmail.com';

    public const PRIMARY_ROLE = 'Master';

    public static function emailPrincipal(): string
    {
        return strtolower(trim((string) config('master.email', self::MASTER_EMAIL)));
    }

    public static function resolverContaPrincipal(): ?User
    {
        $porConfig = User::where('email', self::emailPrincipal())->first();

        if ($porConfig) {
            return $porConfig;
        }

        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', self::PRIMARY_ROLE))
            ->orderBy('id')
            ->first();
    }

    /**
     * Garante roles, permissoes e vinculo do master sem alterar e-mail ou senha.
     *
     * @return array{created: array<int, string>, linked: bool, role: string|null, user_id?: int, error?: string}
     */
    public static function ensure(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = [];

        $knownRoles = Role::pluck('name')->all();
        $knownPermissions = Permission::pluck('name')->all();

        RolesCatalog::seed();

        foreach (Role::pluck('name')->diff($knownRoles) as $roleName) {
            $created[] = "roles:{$roleName}";
        }

        foreach (Permission::pluck('name')->diff($knownPermissions) as $permissionName) {
            $created[] = "permissions:{$permissionName}";
        }

        $master = self::resolverContaPrincipal();

        if (! $master) {
            return [
                'created' => $created,
                'linked' => false,
                'role' => null,
                'error' => 'Usuario Master nao encontrado (e-mail configurado: '.self::emailPrincipal().').',
            ];
        }

        static::fixLegacyModelType($master->id);

        $role = Role::where('name', self::PRIMARY_ROLE)
            ->where('guard_name', RolesCatalog::GUARD)
            ->first();

        if (! $role) {
            $role = Role::create([
                'name' => self::PRIMARY_ROLE,
                'guard_name' => RolesCatalog::GUARD,
            ]);
            $created[] = 'roles:'.self::PRIMARY_ROLE;
            $role->syncPermissions(RolesCatalog::PERMISSIONS);
        }

        $alreadyLinked = DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->where('model_id', $master->id)
            ->where('model_type', User::class)
            ->exists();

        if (! $alreadyLinked) {
            DB::table('model_has_roles')
                ->where('model_id', $master->id)
                ->where('model_type', User::class)
                ->delete();

            DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => User::class,
                'model_id' => $master->id,
            ]);

            $created[] = 'model_has_roles:user#'.$master->id.'->'.self::PRIMARY_ROLE;
        }

        $master->syncRoles([self::PRIMARY_ROLE]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $master->load('roles');

        return [
            'created' => $created,
            'linked' => $master->hasRole(self::PRIMARY_ROLE),
            'role' => $master->roles->first()?->name,
            'user_id' => $master->id,
        ];
    }

    public static function fixLegacyModelType(int $userId): int
    {
        return DB::table('model_has_roles')
            ->where('model_id', $userId)
            ->whereIn('model_type', ['App\User', 'App\\User'])
            ->update(['model_type' => User::class]);
    }

    public static function report(): array
    {
        $master = self::resolverContaPrincipal();

        if ($master) {
            $master->load('roles');
        }

        return [
            'roles' => Role::select('id', 'name', 'guard_name')->orderBy('id')->get()->toArray(),
            'permissions_count' => Permission::count(),
            'role_has_permissions_count' => DB::table('role_has_permissions')->count(),
            'master' => $master ? [
                'id' => $master->id,
                'email' => $master->email,
                'roles' => $master->roles->pluck('name')->all(),
                'model_has_roles' => DB::table('model_has_roles')
                    ->where('model_id', $master->id)
                    ->get()
                    ->toArray(),
            ] : null,
        ];
    }
}

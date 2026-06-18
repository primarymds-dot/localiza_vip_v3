<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EnsureMasterUser;
use App\Support\MasterRoleAccess;
use App\Support\RolesCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterAuthenticationTest extends TestCase
{
    public function test_master_role_access_links_master_user(): void
    {
        $master = \App\Models\User::where('email', MasterRoleAccess::MASTER_EMAIL)->first()
            ?? EnsureMasterUser::run();

        $result = MasterRoleAccess::ensure();

        $this->assertTrue($result['linked']);
        $this->assertSame('Master', $result['role']);
        $this->assertTrue($master->fresh()->hasRole('Master'));
    }

    public function test_roles_are_seeded(): void
    {
        RolesCatalog::seed();

        $this->assertSame(4, Role::count());
        $this->assertTrue(Role::where('name', 'Master')->exists());
        $this->assertTrue(Role::where('name', 'Vendedor')->exists());
        $this->assertTrue(Role::where('name', 'Cliente')->exists());
        $this->assertTrue(Role::where('name', 'API')->exists());
    }

    public function test_master_user_is_created_with_bcrypt_password(): void
    {
        $master = EnsureMasterUser::run();

        $this->assertSame(EnsureMasterUser::EMAIL, $master->email);
        $this->assertTrue(Hash::isHashed((string) $master->password));
        $this->assertTrue(Hash::check(EnsureMasterUser::PASSWORD, (string) $master->password));
        $this->assertTrue($master->hasRole('Master'));
        $this->assertSame('Ativado', $master->status);
    }

    public function test_master_can_login_with_auth_attempt(): void
    {
        EnsureMasterUser::run();
        Auth::logout();

        $this->assertTrue(Auth::attempt([
            'email' => EnsureMasterUser::EMAIL,
            'password' => EnsureMasterUser::PASSWORD,
        ]));

        $this->assertTrue(Auth::check());
        $this->assertSame(EnsureMasterUser::EMAIL, Auth::user()->email);
        $this->assertSame('Ativado', Auth::user()->status);
    }

    public function test_ensure_master_activates_desativado_status(): void
    {
        $master = EnsureMasterUser::run();
        $master->update(['status' => 'Desativado']);

        $this->assertSame('Desativado', $master->fresh()->status);

        EnsureMasterUser::run();

        $this->assertSame('Ativado', $master->fresh()->status);
    }

    public function test_session_persists_between_requests(): void
    {
        $master = EnsureMasterUser::run();

        $this->actingAs($master)
            ->get(route('home'))
            ->assertOk();

        $this->get(route('home'))
            ->assertOk();

        $this->assertAuthenticatedAs($master);
    }

    public function test_logout_redirects_to_login_and_clears_session(): void
    {
        $master = EnsureMasterUser::run();

        $this->actingAs($master)
            ->get(route('logaut'))
            ->assertRedirect(route('login'));

        $this->get(route('home'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_admin_panel(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('configuracao'))->assertRedirect(route('login'));
        $this->get(route('master'))->assertRedirect(route('login'));
    }

    public function test_recover_master_command_restores_lost_password(): void
    {
        RolesCatalog::seed();

        $master = EnsureMasterUser::run();
        $master->update(['password' => Hash::make('senha-perdida')]);

        $this->artisan('app:recover-master', ['--force' => true])
            ->assertSuccessful();

        $master->refresh();

        $this->assertTrue(Hash::check(EnsureMasterUser::recoveryPassword(), (string) $master->password));
        $this->assertTrue($master->hasRole('Master'));
    }

    public function test_recover_master_does_not_affect_other_users(): void
    {
        RolesCatalog::seed();

        $other = User::create([
            'nome' => 'Vendedor Teste',
            'email' => 'vendedor@teste.com',
            'login' => 'vendedor',
            'password' => Hash::make('senha-original'),
            'status' => 'Ativado',
        ]);
        $other->syncRoles(['Vendedor']);

        $originalPassword = $other->password;

        EnsureMasterUser::recover(forcePassword: true);

        $other->refresh();

        $this->assertSame($originalPassword, $other->password);
        $this->assertTrue($other->hasRole('Vendedor'));
        $this->assertFalse($other->hasRole('Master'));
    }

    public function test_master_can_access_admin_panel_routes(): void
    {
        $master = EnsureMasterUser::run();

        $routes = [
            'home',
            'configuracao',
            'master',
            'vendedores',
            'modulos',
            'politicas',
            'termos',
        ];

        foreach ($routes as $route) {
            $this->actingAs($master)
                ->get(route($route))
                ->assertOk();
        }
    }
}

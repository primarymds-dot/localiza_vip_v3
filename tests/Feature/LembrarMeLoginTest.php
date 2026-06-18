<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RolesCatalog;
use App\Support\SessaoUnica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LembrarMeLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'senha123456789';

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
    }

    public function test_login_com_lembrar_me_define_remember_token(): void
    {
        $vendedor = $this->criarVendedor('vendedor-remember@test.com');

        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('production', false)
            ->set('Email', $vendedor->email)
            ->set('Senha', self::SENHA)
            ->set('lembrarMe', true)
            ->call('submit')
            ->assertRedirect(route('home'));

        $vendedor->refresh();

        $this->assertNotNull($vendedor->remember_token);
        $this->assertAuthenticatedAs($vendedor);
    }

    public function test_login_sem_lembrar_me_nao_define_remember_token(): void
    {
        $vendedor = $this->criarVendedor('vendedor-sem-remember@test.com');

        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('production', false)
            ->set('Email', $vendedor->email)
            ->set('Senha', self::SENHA)
            ->set('lembrarMe', false)
            ->call('submit')
            ->assertRedirect(route('home'));

        $vendedor->refresh();

        $this->assertNull($vendedor->remember_token);
    }

    public function test_cookie_remember_restaura_autenticacao_apos_sessao_encerrada(): void
    {
        $vendedor = $this->criarVendedor('vendedor-cookie@test.com');

        Auth::login($vendedor, true);
        SessaoUnica::registrar($vendedor);

        $vendedor->refresh();
        $recaller = implode('|', [
            $vendedor->getAuthIdentifier(),
            $vendedor->getRememberToken(),
            $vendedor->getAuthPassword(),
        ]);

        Auth::logout();
        session()->flush();

        $this->assertGuest();

        $this->withCookie(Auth::guard()->getRecallerName(), $recaller)
            ->get(route('home'))
            ->assertOk();

        $this->assertAuthenticatedAs($vendedor);
    }

    public function test_logout_encerra_autenticacao(): void
    {
        $vendedor = $this->criarVendedor('vendedor-logout@test.com');

        Auth::login($vendedor, true);
        SessaoUnica::registrar($vendedor);

        $this->get(route('logaut'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get(route('home'))
            ->assertRedirect(route('login'));
    }

    public function test_login_livewire_com_remember_persiste_apos_nova_sessao(): void
    {
        $vendedor = $this->criarVendedor('vendedor-livewire-sessao@test.com');

        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('production', false)
            ->set('Email', $vendedor->email)
            ->set('Senha', self::SENHA)
            ->set('lembrarMe', true)
            ->call('submit')
            ->assertRedirect(route('home'));

        $vendedor->refresh();
        $this->assertNotNull($vendedor->remember_token);

        $this->app['session']->flush();
        Auth::logout();

        $this->assertGuest();

        $this->get(route('home'))
            ->assertOk();

        $this->assertAuthenticatedAs($vendedor);
    }

    public function test_logout_invalida_remember_token(): void
    {
        $vendedor = $this->criarVendedor('vendedor-logout-token@test.com');

        Auth::login($vendedor, true);
        SessaoUnica::registrar($vendedor);

        $tokenAntes = $vendedor->fresh()->remember_token;
        $this->assertNotNull($tokenAntes);

        $this->get(route('logaut'))->assertRedirect(route('login'));

        $tokenDepois = $vendedor->fresh()->remember_token;
        $this->assertNotSame($tokenAntes, $tokenDepois);
        $this->assertGuest();
    }

    public function test_sessao_unica_restaura_token_apos_remember_sem_deslogar(): void
    {
        $vendedor = $this->criarVendedor('vendedor-sessao@test.com');

        Auth::login($vendedor, true);
        SessaoUnica::registrar($vendedor);

        $vendedor->refresh();
        $tokenSessao = $vendedor->sessao_ativa_id;
        $recaller = implode('|', [
            $vendedor->getAuthIdentifier(),
            $vendedor->getRememberToken(),
            $vendedor->getAuthPassword(),
        ]);

        Auth::logout();
        session()->flush();

        $this->withCookie(Auth::guard()->getRecallerName(), $recaller)
            ->get(route('home'))
            ->assertOk();

        $this->assertSame($tokenSessao, session('sessao_unica_token'));
        $this->assertAuthenticatedAs($vendedor);
    }

    private function criarVendedor(string $email): User
    {
        $user = User::create([
            'nome' => 'Vendedor',
            'email' => $email,
            'password' => Hash::make(self::SENHA),
            'status' => 'Ativado',
            'status_vendedor' => 'Ativado',
            'data_vencimento' => now()->addMonth(),
        ]);

        $user->syncRoles('Vendedor');

        return $user;
    }
}

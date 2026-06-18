<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EnsureMasterUser;
use App\Support\NotificacaoGlobalSessao;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificacaoGlobalSessaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_fechar_persiste_na_sessao_ate_logout(): void
    {
        RolesCatalog::seed();
        $master = EnsureMasterUser::run();

        $this->actingAs($master)
            ->post(route('notificacao-global.fechar'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertTrue(NotificacaoGlobalSessao::fechadaPeloUsuario());

        $this->get(route('home'))->assertOk();

        $this->assertTrue(NotificacaoGlobalSessao::fechadaPeloUsuario());
    }

    public function test_logout_limpa_estado_de_fechamento(): void
    {
        RolesCatalog::seed();
        $master = EnsureMasterUser::run();

        $this->actingAs($master)->post(route('notificacao-global.fechar'));
        $this->assertTrue(NotificacaoGlobalSessao::fechadaPeloUsuario());

        $this->get(route('logaut'))->assertRedirect(route('login'));

        $this->assertFalse(NotificacaoGlobalSessao::fechadaPeloUsuario());
    }

    public function test_limpar_remove_flag_da_sessao(): void
    {
        session([NotificacaoGlobalSessao::CHAVE => true]);
        $this->assertTrue(NotificacaoGlobalSessao::fechadaPeloUsuario());

        NotificacaoGlobalSessao::limpar();

        $this->assertFalse(NotificacaoGlobalSessao::fechadaPeloUsuario());
    }
}

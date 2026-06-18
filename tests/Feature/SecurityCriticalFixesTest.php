<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\User;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityCriticalFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
    }

    public function test_cron_rejeita_sem_token_em_ambiente_de_teste(): void
    {
        config(['security.cron_secret' => 'segredo-cron-teste']);

        $this->getJson('/api/cron')->assertForbidden();
    }

    public function test_cron_aceita_token_valido(): void
    {
        config(['security.cron_secret' => 'segredo-cron-teste']);

        $this->getJson('/api/cron?token=segredo-cron-teste')->assertOk();
    }

    public function test_consulta_mp_rejeita_usuario_nao_autenticado(): void
    {
        $this->getJson('/api/consulta/12345')->assertUnauthorized();
    }

    public function test_consulta_mp_rejeita_vendedor_sem_pedido_vinculado(): void
    {
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor@test.com');
        $outro = $this->criarUsuario('Vendedor', 'outro@test.com');

        Pedido::create([
            'vendedor_id' => $outro->id,
            'identificador_pagamento' => 'mp-999',
            'status' => 'Aguardando',
        ]);

        $this->actingAs($vendedor)
            ->getJson('/api/consulta/mp-999')
            ->assertForbidden();
    }

    public function test_consulta_mp_permite_vendedor_do_pedido(): void
    {
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor2@test.com');

        Pedido::create([
            'vendedor_id' => $vendedor->id,
            'identificador_pagamento' => 'mp-111',
            'status' => 'Aguardando',
        ]);

        $response = $this->actingAs($vendedor)
            ->getJson('/api/consulta/mp-111');

        $this->assertNotContains($response->status(), [401, 403]);
    }

    public function test_autorizacao_recurso_bloqueia_cliente_de_outro_vendedor(): void
    {
        $vendedorA = $this->criarUsuario('Vendedor', 'va@test.com');
        $vendedorB = $this->criarUsuario('Vendedor', 'vb@test.com');

        $cliente = User::create([
            'nome' => 'Cliente B',
            'email' => 'clienteb@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedorB->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        $this->actingAs($vendedorA);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        \App\Support\AutorizacaoRecurso::exigirCliente($cliente);
    }

    public function test_autorizacao_recurso_permite_cliente_do_vendedor(): void
    {
        $vendedor = $this->criarUsuario('Vendedor', 'vown@test.com');

        $cliente = User::create([
            'nome' => 'Cliente OK',
            'email' => 'clienteok@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedor->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        $this->actingAs($vendedor);

        $this->assertSame(
            $cliente->id,
            \App\Support\AutorizacaoRecurso::exigirCliente($cliente)->id
        );
    }

    private function criarUsuario(string $role, string $email): User
    {
        $user = User::create([
            'nome' => $role,
            'email' => $email,
            'password' => Hash::make('senha123456789'),
            'status' => 'Ativado',
            'status_vendedor' => 'Ativado',
        ]);

        $user->syncRoles($role);

        return $user;
    }
}

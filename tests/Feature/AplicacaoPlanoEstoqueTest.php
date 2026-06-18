<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Models\User;
use App\Support\AutorizacaoRecurso;
use App\Support\EstoquePlano;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AplicacaoPlanoEstoqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
        EstoquePlano::garantirInfraestrutura();
    }

    public function test_vendedor_pode_aplicar_plano_do_proprio_estoque_ao_seu_cliente(): void
    {
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor@test.com');
        $plano = Plano::create([
            'nome' => 'Mensal',
            'periodo' => 30,
            'valor' => 99.90,
            'ordem' => 1,
        ]);

        EstoquePlano::creditarCompra($vendedor->id, $plano->id);

        $cliente = User::create([
            'nome' => 'Cliente',
            'email' => 'cliente@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedor->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        $this->actingAs($vendedor);

        $this->assertTrue(AutorizacaoRecurso::podeAplicarPlanoEstoque($cliente, $plano->id));

        EstoquePlano::venderParaCliente($vendedor, $plano, $cliente);

        $this->assertSame(0, EstoquePlano::quantidade($vendedor->id, $plano->id));
        $this->assertDatabaseHas('historico_estoque_planos', [
            'vendedor_id' => $vendedor->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'tipo' => 'VENDA_CLIENTE',
            'delta' => -1,
        ]);
    }

    public function test_vendedor_nao_pode_aplicar_plano_em_cliente_de_outro_vendedor(): void
    {
        $vendedorA = $this->criarUsuario('Vendedor', 'va@test.com');
        $vendedorB = $this->criarUsuario('Vendedor', 'vb@test.com');

        $plano = Plano::create([
            'nome' => 'Semanal',
            'periodo' => 7,
            'valor' => 49.90,
            'ordem' => 2,
        ]);

        EstoquePlano::creditarCompra($vendedorA->id, $plano->id);

        $clienteB = User::create([
            'nome' => 'Cliente B',
            'email' => 'clienteb@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedorB->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        $this->actingAs($vendedorA);

        $this->assertFalse(AutorizacaoRecurso::podeAplicarPlanoEstoque($clienteB, $plano->id));

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        AutorizacaoRecurso::exigirAplicacaoPlanoEstoque($clienteB, $plano->id);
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

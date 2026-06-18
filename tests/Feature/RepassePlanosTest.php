<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\User;
use App\Support\RepassePlanos;
use App\Support\RolesCatalog;
use App\Support\TransferenciaCredito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RepassePlanosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
    }

    public function test_aprovacao_de_pedido_credita_vendedor_e_registra_historico(): void
    {
        $master = $this->criarUsuario('Master', 'master@test.com');
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor@test.com');

        $pedido = Pedido::create([
            'vendedor_id' => $vendedor->id,
            'valor' => 150,
            'periodo' => 30,
            'status' => 'Aguardando',
            'tipo_recebimento' => 'Manual',
        ]);

        RepassePlanos::processarPagamentoPedido($pedido, $master);

        $vendedor->refresh();

        $this->assertSame(150.0, (float) $vendedor->saldo);
        $this->assertDatabaseHas('historico_transferencias', [
            'origem_id' => $master->id,
            'destino_id' => $vendedor->id,
            'valor' => 150,
            'tipo' => 'MASTER_VENDEDOR',
        ]);
    }
    }

    public function test_vendedor_transfere_para_cliente_sem_debitar_master(): void
    {
        $master = $this->criarUsuario('Master', 'master2@test.com');
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor2@test.com');
        $vendedor->update(['saldo' => 100]);

        $cliente = User::create([
            'nome' => 'Cliente',
            'email' => 'cliente@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedor->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        TransferenciaCredito::executar($vendedor, $cliente->email, 40, 'Vendedor');

        $master->refresh();
        $vendedor->refresh();
        $cliente->refresh();

        $this->assertSame(0.0, (float) $master->saldo);
        $this->assertSame(60.0, (float) $vendedor->saldo);
        $this->assertSame(40.0, (float) $cliente->saldo);

        $this->assertDatabaseHas('historico_transferencias', [
            'origem_id' => $vendedor->id,
            'destino_id' => $cliente->id,
            'valor' => 40,
            'tipo' => 'VENDEDOR_CLIENTE',
        ]);
    }

    public function test_resumo_do_vendedor_agrega_saldo_distribuicao_e_clientes(): void
    {
        $master = $this->criarUsuario('Master', 'master3@test.com');
        $vendedor = $this->criarUsuario('Vendedor', 'vendedor3@test.com');

        RepassePlanos::liberarCreditoPlano($master, $vendedor, 200);
        $vendedor->refresh();

        $cliente = User::create([
            'nome' => 'Cliente Resumo',
            'email' => 'cliente-resumo@test.com',
            'password' => Hash::make('senha123456789'),
            'vendedor_id' => $vendedor->id,
            'status' => 'Ativado',
        ])->syncRoles('Cliente');

        TransferenciaCredito::executar($vendedor->fresh(), $cliente->email, 50, 'Vendedor');

        $resumo = RepassePlanos::resumoVendedor($vendedor->id);

        $this->assertSame(150.0, $resumo['saldo']);
        $this->assertSame(200.0, $resumo['creditos_recebidos']);
        $this->assertSame(50.0, $resumo['creditos_distribuidos']);
        $this->assertSame(1, $resumo['clientes']);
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

<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Models\User;
use App\Support\EstoquePlano;
use App\Support\ExclusaoPlano;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExclusaoPlanoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
        EstoquePlano::garantirInfraestrutura();
    }

    public function test_bloqueia_exclusao_quando_plano_possui_estoque(): void
    {
        $vendedor = $this->criarVendedor();
        $plano = $this->criarPlano();

        EstoquePlano::creditarCompra($vendedor->id, $plano->id);

        $this->assertTrue(ExclusaoPlano::possuiVinculos($plano->id));

        $resultado = ExclusaoPlano::tentarExcluir($plano->id);

        $this->assertFalse($resultado['ok']);
        $this->assertSame(ExclusaoPlano::MENSAGEM_BLOQUEIO, $resultado['mensagem']);
        $this->assertDatabaseHas('planos', ['id' => $plano->id]);
    }

    public function test_permite_excluir_plano_sem_vinculos(): void
    {
        $plano = $this->criarPlano();

        $this->assertFalse(ExclusaoPlano::possuiVinculos($plano->id));

        $resultado = ExclusaoPlano::tentarExcluir($plano->id);

        $this->assertTrue($resultado['ok']);
        $this->assertDatabaseMissing('planos', ['id' => $plano->id]);
    }

    public function test_inativar_plano_marca_como_inativo(): void
    {
        $plano = $this->criarPlano();

        $this->assertTrue(ExclusaoPlano::inativar($plano->id));
        $this->assertDatabaseHas('planos', [
            'id' => $plano->id,
            'ativo' => false,
        ]);
    }

    private function criarPlano(): Plano
    {
        return Plano::create([
            'nome' => 'Mensal',
            'periodo' => 30,
            'valor' => 99.90,
            'ordem' => 1,
            'ativo' => true,
        ]);
    }

    private function criarVendedor(): User
    {
        return User::create([
            'nome' => 'Vendedor',
            'email' => 'vendedor-plano@test.com',
            'password' => Hash::make('senha123456789'),
            'status' => 'Ativado',
        ])->syncRoles('Vendedor');
    }
}

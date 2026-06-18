<?php

namespace Tests\Feature;

use App\Models\Historico_consulta;
use App\Models\Modulo;
use App\Models\Plano;
use App\Models\User;
use App\Support\LimiteConsultaPlano;
use App\Support\RolesCatalog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LimiteConsultaPlanoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
    }

    public function test_bloqueia_consulta_inclusa_no_plano_ao_atingir_limite_diario(): void
    {
        $plano = Plano::create([
            'nome' => 'Básico',
            'periodo' => 30,
            'limite_consultas_diario' => 2,
            'valor' => 50,
            'ordem' => 1,
        ]);

        $cliente = $this->criarClienteComPlano($plano);

        Modulo::create([
            'nome' => 'cpf',
            'valor' => 0,
            'status' => 'Ativado',
            'qtd_diaria' => 0,
            'tipo_cobranca' => 'plano',
        ]);

        $this->registrarConsultaSucesso($cliente->id, 'cpf');
        $this->registrarConsultaSucesso($cliente->id, 'cpf');

        $modulo = Modulo::where('nome', 'cpf')->firstOrFail();

        $this->assertSame(
            LimiteConsultaPlano::MENSAGEM_LIMITE,
            LimiteConsultaPlano::verificar($cliente, $modulo, 'Cliente')
        );
    }

    public function test_nao_bloqueia_modulo_prepago_quando_limite_do_plano_foi_atingido(): void
    {
        $plano = Plano::create([
            'nome' => 'Básico',
            'periodo' => 30,
            'limite_consultas_diario' => 1,
            'valor' => 50,
            'ordem' => 1,
        ]);

        $cliente = $this->criarClienteComPlano($plano);

        Modulo::create([
            'nome' => 'cpf',
            'valor' => 0,
            'status' => 'Ativado',
            'qtd_diaria' => 0,
            'tipo_cobranca' => 'plano',
        ]);

        Modulo::create([
            'nome' => 'cep',
            'valor' => 1,
            'status' => 'Ativado',
            'qtd_diaria' => 0,
            'tipo_cobranca' => 'prepago',
        ]);

        $this->registrarConsultaSucesso($cliente->id, 'cpf');

        $moduloPrepago = Modulo::where('nome', 'cep')->firstOrFail();

        $this->assertNull(
            LimiteConsultaPlano::verificar($cliente, $moduloPrepago, 'Cliente')
        );
    }

    public function test_nao_renova_limite_quando_plano_esta_vencido(): void
    {
        $plano = Plano::create([
            'nome' => 'Básico',
            'periodo' => 30,
            'limite_consultas_diario' => 1,
            'valor' => 50,
            'ordem' => 1,
        ]);

        $cliente = $this->criarClienteComPlano($plano, now()->subDay());

        Modulo::create([
            'nome' => 'cpf',
            'valor' => 0,
            'status' => 'Ativado',
            'qtd_diaria' => 0,
            'tipo_cobranca' => 'plano',
        ]);

        $this->registrarConsultaSucesso($cliente->id, 'cpf');

        $modulo = Modulo::where('nome', 'cpf')->firstOrFail();

        $this->assertNull(LimiteConsultaPlano::verificar($cliente, $modulo, 'Cliente'));
        $this->assertFalse(LimiteConsultaPlano::resumoUso($cliente, 'Cliente')['ativo']);
    }

    public function test_contagem_diaria_reinicia_em_novo_dia(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 23:59:00', config('app.timezone')));

        $plano = Plano::create([
            'nome' => 'Básico',
            'periodo' => 30,
            'limite_consultas_diario' => 1,
            'valor' => 50,
            'ordem' => 1,
        ]);

        $cliente = $this->criarClienteComPlano($plano);

        Modulo::create([
            'nome' => 'cpf',
            'valor' => 0,
            'status' => 'Ativado',
            'qtd_diaria' => 0,
            'tipo_cobranca' => 'plano',
        ]);

        $this->registrarConsultaSucesso($cliente->id, 'cpf');

        $modulo = Modulo::where('nome', 'cpf')->firstOrFail();

        $this->assertSame(
            LimiteConsultaPlano::MENSAGEM_LIMITE,
            LimiteConsultaPlano::verificar($cliente, $modulo, 'Cliente')
        );

        Carbon::setTestNow(Carbon::parse('2026-06-16 00:01:00', config('app.timezone')));

        $this->assertNull(LimiteConsultaPlano::verificar($cliente, $modulo, 'Cliente'));
        $this->assertSame(0, LimiteConsultaPlano::resumoUso($cliente, 'Cliente')['usado']);

        Carbon::setTestNow();
    }

    private function criarClienteComPlano(Plano $plano, ?Carbon $vencimento = null): User
    {
        $vencimento ??= now()->addDays(10);

        return User::create([
            'nome' => 'Cliente',
            'email' => uniqid('cliente', true) . '@test.com',
            'password' => Hash::make('senha123456789'),
            'status' => 'Ativado',
            'plano_id' => $plano->id,
            'data_vencimento' => $vencimento->format('Y-m-d H:i'),
        ])->syncRoles('Cliente');
    }

    private function registrarConsultaSucesso(int $consultanteId, string $modulo): void
    {
        Historico_consulta::create([
            'vendedor_id' => 1,
            'consultante_id' => $consultanteId,
            'data' => now(),
            'modulo' => $modulo,
            'painel_ou_api' => 'Painel',
            'status' => 'Sucesso',
            'mensagem' => 'Sucesso',
        ]);
    }
}

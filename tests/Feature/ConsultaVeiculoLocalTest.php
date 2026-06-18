<?php

namespace Tests\Feature;

use App\Http\Controllers\BuscarDadosController;
use App\Services\Veiculo\ConsultaVeiculoPorRenavamService;
use App\Support\ConsultaVeiculoLocal;
use Tests\TestCase;

class ConsultaVeiculoLocalTest extends TestCase
{
    public function test_renavam_nao_encontrado_retorna_mensagem_amigavel(): void
    {
        $this->mock(ConsultaVeiculoPorRenavamService::class, function ($mock) {
            $mock->shouldReceive('buscar')->once()->andReturn(null);
        });

        $resposta = (new BuscarDadosController)->consulta([
            'modulo' => 'renavam',
            'campo' => '12345678901',
            'painel' => true,
        ]);

        $this->assertSame(400, $resposta['status']);
        $this->assertSame(
            ConsultaVeiculoLocal::MENSAGEM_NAO_ENCONTRADO,
            $resposta['mensagem']
        );
    }
}

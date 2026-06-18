<?php

namespace Tests\Unit;

use App\Support\ApresentacaoDebitosEstaduais;
use App\Support\ApresentacaoGravameCompleto;
use App\Support\ApresentacaoModulosVeicularesExpandidos;
use Tests\TestCase;

class ApresentacaoModulosVeicularesExpandidosTest extends TestCase
{
    public function test_modulos_expandidos_estao_registrados(): void
    {
        $this->assertTrue(ApresentacaoModulosVeicularesExpandidos::ehModulo('gravame_completo'));
        $this->assertTrue(ApresentacaoModulosVeicularesExpandidos::ehModulo('debitos_estaduais'));
        $this->assertFalse(ApresentacaoModulosVeicularesExpandidos::ehModulo('comunicacao_venda'));
    }

    public function test_gravame_completo_normaliza_lista_de_gravames(): void
    {
        $dados = ApresentacaoGravameCompleto::fromPayload([
            'request_uid' => 'uid-1',
            'result' => [
                'veiculo' => ['placa' => 'ABC1D23', 'chassi' => 'CHASSI123'],
                'gravames' => [[
                    'numeroRestricao' => '123',
                    'financeiraNome' => 'Banco X',
                ]],
            ],
        ]);

        $this->assertNotNull($dados);
        $this->assertCount(2, $dados['secoes']);
        $this->assertStringContainsString('Gravame Completo', ApresentacaoGravameCompleto::formatarTexto($dados));
    }

    public function test_debitos_estaduais_extrai_bloco_estadual(): void
    {
        $dados = ApresentacaoDebitosEstaduais::fromPayload([
            'campo' => 'ABC1D23',
            'request_uid' => 'uid-2',
            'result' => [
                'dados_do_veiculo' => ['placa' => 'ABC1D23', 'uf' => 'SP'],
                'debitos_estaduais' => ['debitosdeipva' => 'R$ 100,00'],
            ],
        ]);

        $this->assertNotNull($dados);
        $this->assertSame('R$ 100,00', $dados['secoes'][1]['campos']['Débitos IPVA']);
    }
}

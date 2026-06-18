<?php

namespace Tests\Unit;

use App\Support\ApresentacaoResultadoVeicular;
use App\Support\ConsultaVeiculoLocal;
use PHPUnit\Framework\TestCase;

class ApresentacaoResultadoVeicularTest extends TestCase
{
    public function test_normaliza_todos_os_campos_conhecidos_e_extras(): void
    {
        $apresentacao = ApresentacaoResultadoVeicular::normalizar([
            'placa' => 'ABC1D23',
            'chassi' => '9BWZZZ377VT004251',
            'renavam' => '12345678901',
            'marca_modelo' => 'FIAT/UNO',
            'ano_fabricacao' => '2020',
            'ano_modelo' => '2021',
            'combustivel' => 'FLEX',
            'municipio' => 'CURITIBA',
            'uf' => 'PR',
            'situacao_veiculo' => 'CIRCULACAO',
            'tipo_veiculo' => 'AUTOMOVEL',
            'proprietario' => 'JOAO DA SILVA',
        ]);

        $this->assertNotEmpty($apresentacao['secoes']);

        $todosCampos = [];
        foreach ($apresentacao['secoes'] as $secao) {
            foreach ($secao['campos'] as $label => $valor) {
                $todosCampos[$label] = $valor;
            }
        }

        $this->assertSame('ABC1D23', $todosCampos['Placa'] ?? null);
        $this->assertSame('12345678901', $todosCampos['Renavam'] ?? null);
        $this->assertSame('JOAO DA SILVA', $todosCampos['Proprietario'] ?? null);
    }

    public function test_modulos_locais_sao_considerados_veiculares(): void
    {
        $this->assertTrue(ApresentacaoResultadoVeicular::ehModuloVeicular('placa'));
        $this->assertTrue(ApresentacaoResultadoVeicular::ehModuloVeicular('chassi'));
        $this->assertTrue(ApresentacaoResultadoVeicular::ehModuloVeicular('renavam'));
    }

    public function test_mensagem_nao_encontrado_esta_definida(): void
    {
        $this->assertSame(
            'Veículo não encontrado na base de dados.',
            ConsultaVeiculoLocal::MENSAGEM_NAO_ENCONTRADO
        );
    }
}

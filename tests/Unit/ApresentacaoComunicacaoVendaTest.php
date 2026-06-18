<?php

namespace Tests\Unit;

use App\Support\ApresentacaoComunicacaoVenda;
use Tests\TestCase;

class ApresentacaoComunicacaoVendaTest extends TestCase
{
    public function test_normaliza_campos_da_comunicacao_de_venda(): void
    {
        $payload = [
            'modulo' => 'comunicacao_venda',
            'campo' => 'ABC1D23',
            'request_uid' => 'uid-teste-123',
            'result' => [
                'dados_do_veiculo' => [
                    'placa' => 'ABC1D23',
                ],
                'comunicacao_de_vendas' => [
                    'comunicacaodevendas' => 'NAO CONSTA COMUNICACAO DE VENDAS',
                    'datacomunicacao' => '',
                    'datadevendas' => '',
                ],
                'restricoes_e_impedimentos' => [
                    'comunicado_venda' => 'SEM RESTRICAO',
                ],
            ],
        ];

        $apresentacao = ApresentacaoComunicacaoVenda::fromPayload($payload);

        $this->assertNotNull($apresentacao);
        $campos = $apresentacao['secoes'][0]['campos'];

        $this->assertSame('ABC1D23', $campos['Placa']);
        $this->assertSame('NAO CONSTA COMUNICACAO DE VENDAS', $campos['Situação da Comunicação de Venda']);
        $this->assertSame('Não informado', $campos['Data da Comunicação']);
        $this->assertSame('Não informado', $campos['Data da Venda']);
        $this->assertSame('SEM RESTRICAO', $campos['Comunicado de Venda']);
        $this->assertSame('uid-teste-123', $campos['Request UID']);
    }

    public function test_formatar_texto_inclui_titulo_do_modulo(): void
    {
        $dados = ApresentacaoComunicacaoVenda::normalizar([
            'dados_do_veiculo' => ['placa' => 'XYZ9A87'],
            'comunicacao_de_vendas' => ['comunicacaodevendas' => 'CONSTA'],
        ], ['request_uid' => 'abc']);

        $texto = ApresentacaoComunicacaoVenda::formatarTexto($dados);

        $this->assertStringContainsString('=== COMUNICAÇÃO DE VENDA ===', $texto);
        $this->assertStringContainsString('Situação da Comunicação de Venda: CONSTA', $texto);
    }
}

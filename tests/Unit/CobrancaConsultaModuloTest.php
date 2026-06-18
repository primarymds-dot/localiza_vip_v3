<?php



namespace Tests\Unit;



use App\Support\CobrancaConsultaModulo;

use PHPUnit\Framework\TestCase;



class CobrancaConsultaModuloTest extends TestCase

{

    public function test_resposta_invalida_quando_status_400(): void

    {

        $this->assertFalse(CobrancaConsultaModulo::respostaComDadosValidos([

            'status' => 400,

            'mensagem' => 'Dados não encontrado',

            'dados' => '',

            'dados2' => null,

        ]));

    }



    public function test_resposta_valida_com_texto(): void

    {

        $this->assertTrue(CobrancaConsultaModulo::respostaComDadosValidos([

            'status' => 200,

            'mensagem' => 'Sucesso',

            'dados' => '{"cpf":"123"}',

            'dados2' => null,

        ]));

    }



    public function test_resposta_valida_com_payload_publico(): void

    {

        $this->assertTrue(CobrancaConsultaModulo::respostaComDadosValidos([

            'status' => 200,

            'mensagem' => 'Sucesso',

            'dados' => '',

            'dados2' => [

                'modulo' => 'cep',

                'dados' => ['logradouro' => 'Rua A'],

            ],

        ]));

    }



    public function test_resposta_invalida_quando_payload_vazio(): void

    {

        $this->assertFalse(CobrancaConsultaModulo::respostaComDadosValidos([

            'status' => 200,

            'mensagem' => 'Sucesso',

            'dados' => '',

            'dados2' => [

                'modulo' => 'cpf',

                'resultados' => [],

            ],

        ]));

    }



    public function test_status_falha_para_dados_nao_encontrado(): void

    {

        $this->assertSame(

            'Dados não encontrado',

            CobrancaConsultaModulo::statusFalha('Dados não encontrado')

        );

    }

}



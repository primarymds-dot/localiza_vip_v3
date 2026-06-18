<?php

namespace Tests\Unit;

use App\Support\PlaceholderConsultaModulo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlaceholderConsultaModuloTest extends TestCase
{
    #[DataProvider('modulosComPlaceholder')]
    public function test_retorna_placeholder_esperado_por_modulo(string $modulo, string $esperado): void
    {
        $this->assertSame($esperado, PlaceholderConsultaModulo::paraModulo($modulo));
    }

    public static function modulosComPlaceholder(): array
    {
        return [
            ['placa', 'Digite a placa para consultar o veículo'],
            ['completa', 'Digite a placa para obter a consulta completa'],
            ['chassi', 'Digite o chassi para consultar o veículo'],
            ['renavam', 'Digite o RENAVAM para consultar o veículo'],
            ['debitos_restricoes', 'Digite a placa para obter débitos e restrições'],
            ['comunicacao_venda', 'Digite a placa para consultar comunicação de venda'],
            ['gravame_completo', 'Digite a placa para consultar gravame completo'],
            ['historico_proprietarios_avancado', 'Digite a placa para consultar histórico avançado de proprietários'],
            ['leilao_avancado', 'Digite a placa para consultar leilão avançado'],
            ['debitos_estaduais', 'Digite a placa para consultar débitos estaduais'],
            ['decodificacao_atpve', 'Cole a imagem do QR Code ATPVe em Base64'],
            ['registro_comunicacao_venda', 'Informe os dados em JSON (veículo, vendedor, comprador e venda)'],
            ['cancelamento_comunicacao_venda', 'Informe placa|RENAVAM|nº transação (opcional: |nº CRV|motivo)'],
            ['gravame', 'Digite a placa para verificar gravame'],
            ['roubo_furto', 'Digite a placa para verificar roubo e furto'],
            ['sinistro', 'Digite a placa para verificar sinistro'],
            ['leilao', 'Digite a placa para verificar histórico de leilão'],
            ['historico_proprietarios', 'Digite a placa para obter o histórico de proprietários'],
            ['recall', 'Digite a placa para verificar recalls do veículo'],
            ['cpf', 'Digite o CPF'],
            ['cnpj', 'Digite o CNPJ'],
            ['email', 'Digite o e-mail'],
            ['telefone', 'Digite o telefone com DDD'],
            ['cep', 'Digite o CEP'],
            ['dados_cadastrais', 'Digite o CPF para consultar dados cadastrais'],
            ['vinculos_empresariais', 'Digite o CPF para consultar vínculos empresariais'],
            ['situacao_cpf', 'Digite CPF e data de nascimento'],
            ['situacao_cnpj', 'Digite o CNPJ para consultar situação cadastral'],
            ['localizacao_telefone', 'Digite o telefone com DDD'],
            ['score', 'Digite CPF ou CNPJ para consultar score'],
            ['protestos', 'Digite CPF ou CNPJ para consultar protestos'],
            ['processos_judiciais', 'Digite CPF ou CNPJ para consultar processos judiciais'],
            ['mandados_cnj', 'Digite o CPF para consultar mandados CNJ'],
        ];
    }

    public function test_retorna_fallback_para_modulo_desconhecido(): void
    {
        $this->assertSame(
            'Digite o valor da consulta',
            PlaceholderConsultaModulo::paraModulo('fipe')
        );
    }
}

<?php

namespace Tests\Unit;

use App\Support\DataCubeDocumento;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataCubeDocumentoTest extends TestCase
{
    public function test_detecta_cpf_e_cnpj(): void
    {
        $this->assertSame('cpf', DataCubeDocumento::tipoDocumento('123.456.789-09'));
        $this->assertSame('cnpj', DataCubeDocumento::tipoDocumento('12.345.678/0001-90'));
    }

    public function test_parse_telefone(): void
    {
        $parse = DataCubeDocumento::parseTelefone('(19) 99888-7766');

        $this->assertSame('19', $parse['ddd'] ?? null);
        $this->assertSame('998887766', $parse['numero'] ?? null);
    }

    #[DataProvider('cpfComDataProvider')]
    public function test_parse_cpf_com_data(string $entrada, ?string $dataEsperada): void
    {
        $parse = DataCubeDocumento::parseCpfComDataNascimento($entrada);

        $this->assertNotNull($parse);
        $this->assertSame('12345678909', $parse['cpf']);
        $this->assertSame($dataEsperada, $parse['data_nascimento']);
    }

    public static function cpfComDataProvider(): array
    {
        return [
            ['123.456.789-09, 01/01/1990', '01/01/1990'],
            ['12345678909|01/01/1990', '01/01/1990'],
            ['12345678909', null],
        ];
    }
}

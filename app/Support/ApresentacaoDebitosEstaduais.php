<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoDebitosEstaduais
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'debitos_estaduais';
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $dados2): ?array
    {
        $result = $dados2['result'] ?? null;

        if (! is_array($result) || $result === []) {
            return null;
        }

        return self::normalizar($result, $dados2);
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function normalizar(array $result, array $meta = []): array
    {
        $debitos = self::bloco($result, 'debitos_estaduais');
        $veiculo = self::bloco($result, 'dados_do_veiculo');

        $camposDebitos = self::filtrarCampos([
            'Débitos IPVA' => self::campo($debitos, ['debitosdeipva', 'ipva']),
            'Débitos Licenciamento' => self::campo($debitos, ['debitosdelicenciamento', 'licenciamento']),
            'Débitos Multas' => self::campo($debitos, ['debitosdemultas', 'multas']),
            'Multas RENAINF' => self::campo($debitos, ['multasrenainf']),
            'Dívida Ativa' => self::campo($debitos, ['dividaativa', 'divida_ativa']),
            'Outros Débitos' => self::campo($debitos, ['outrosdebitos', 'outros_debitos']),
        ]);

        $camposVeiculo = self::filtrarCampos([
            'Placa' => self::campo($veiculo, ['placa']) ?? self::campo($meta, ['campo', 'placa']),
            'UF' => self::campo($veiculo, ['uf']),
            'Município' => self::campo($veiculo, ['municipio']),
            'RENAVAM' => self::campo($veiculo, ['renavam']),
            'Request UID' => self::campo($meta, ['request_uid']),
        ]);

        $secoes = [];

        if ($camposVeiculo !== []) {
            $secoes[] = [
                'titulo' => 'Veículo',
                'emoji' => '🚗',
                'largura' => 'col-12',
                'icone' => 'fas fa-car',
                'campos' => $camposVeiculo,
            ];
        }

        if ($camposDebitos !== []) {
            $secoes[] = [
                'titulo' => 'Débitos Estaduais',
                'emoji' => '💰',
                'largura' => 'col-12',
                'icone' => 'fas fa-file-invoice-dollar',
                'campos' => $camposDebitos,
            ];
        }

        if ($secoes === []) {
            $secoes[] = [
                'titulo' => 'Débitos Estaduais',
                'emoji' => '💰',
                'largura' => 'col-12',
                'icone' => 'fas fa-file-invoice-dollar',
                'campos' => ['Situação' => 'Nenhum débito estadual retornado para a placa informada.'],
            ];
        }

        return [
            'titulo' => 'Débitos Estaduais',
            'secoes' => $secoes,
            'raw' => $result,
            'meta' => $meta,
        ];
    }
}

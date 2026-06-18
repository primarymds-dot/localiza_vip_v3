<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoGravameCompleto
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'gravame_completo';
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
        $veiculo = self::bloco($result, 'veiculo');
        $gravames = $result['gravames'] ?? [];

        $secoes = [];

        $camposVeiculo = self::filtrarCampos([
            'Placa' => self::campo($veiculo, ['placa']) ?? self::campo($meta, ['campo', 'placa']),
            'Chassi' => self::campo($veiculo, ['chassi']),
            'Request UID' => self::campo($meta, ['request_uid']),
        ]);

        if ($camposVeiculo !== []) {
            $secoes[] = [
                'titulo' => 'Veículo',
                'emoji' => '🚗',
                'largura' => 'col-12',
                'icone' => 'fas fa-car',
                'campos' => $camposVeiculo,
            ];
        }

        if (is_array($gravames)) {
            foreach ($gravames as $indice => $gravame) {
                if (! is_array($gravame)) {
                    continue;
                }

                $campos = self::filtrarCampos([
                    'Número da Restrição' => self::campo($gravame, ['numeroRestricao', 'numero_restricao']),
                    'Data da Restrição' => self::campo($gravame, ['dataRestricao', 'data_restricao']),
                    'UF da Restrição' => self::campo($gravame, ['ufRestricao', 'uf_restricao']),
                    'Status' => self::campo($gravame, ['status']),
                    'Nome do Financiado' => self::campo($gravame, ['nomeFinanciado', 'nome_financiado']),
                    'Documento do Financiado' => self::campo($gravame, ['documentoFinanciado', 'documento_financiado']),
                    'Financeira' => self::campo($gravame, ['financeiraNome', 'financeira_nome']),
                    'Código Financeira' => self::campo($gravame, ['codigoFinanceira', 'codigo_financeira']),
                    'Número do Contrato' => self::campo($gravame, ['numeroContrato', 'numero_contrato']),
                    'UF do Contrato' => self::campo($gravame, ['ufContrato', 'uf_contrato']),
                    'Data do Contrato' => self::campo($gravame, ['dataContrato', 'data_contrato']),
                ]);

                if ($campos === []) {
                    continue;
                }

                $secoes[] = [
                    'titulo' => 'Gravame ' . ((int) $indice + 1),
                    'emoji' => '🔒',
                    'largura' => 'col-12',
                    'icone' => 'fas fa-lock',
                    'campos' => $campos,
                ];
            }
        }

        if ($secoes === []) {
            $secoes[] = [
                'titulo' => 'Gravame Completo',
                'emoji' => '🔒',
                'largura' => 'col-12',
                'icone' => 'fas fa-lock',
                'campos' => ['Situação' => 'Nenhum gravame retornado para a placa informada.'],
            ];
        }

        return [
            'titulo' => 'Gravame Completo',
            'secoes' => $secoes,
            'raw' => $result,
            'meta' => $meta,
        ];
    }
}

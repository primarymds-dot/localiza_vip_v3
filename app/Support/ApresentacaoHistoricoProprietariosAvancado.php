<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoHistoricoProprietariosAvancado
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'historico_proprietarios_avancado';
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
        $secoes = [];

        $camposVeiculo = self::filtrarCampos([
            'Placa' => self::campo($result, ['placa']) ?? self::campo($meta, ['campo', 'placa']),
            'Chassi' => self::campo($result, ['chassi']),
            'Ano de Fabricação' => self::campo($result, ['ano_fabricacao', 'anofabricacao']),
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

        $proprietarios = $result['proprietarios'] ?? $result['historico'] ?? [];

        if (is_array($proprietarios)) {
            foreach ($proprietarios as $indice => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $campos = self::filtrarCampos([
                    'Ocorrência' => self::campo($item, ['ocorrencia']),
                    'UF' => self::campo($item, ['uf']),
                    'Município' => self::campo($item, ['municipio']),
                    'Ano de Exercício' => self::campo($item, ['ano_exercicio', 'ano']),
                    'Proprietário' => self::campo($item, ['proprietario', 'nome']),
                    'Documento' => self::campo($item, ['documento']),
                    'Tipo de Documento' => self::campo($item, ['tipo_documento', 'tipodocumento']),
                ]);

                if ($campos === []) {
                    continue;
                }

                $secoes[] = [
                    'titulo' => 'Proprietário ' . ((int) $indice + 1),
                    'emoji' => '👤',
                    'largura' => 'col-12',
                    'icone' => 'fas fa-user',
                    'campos' => $campos,
                ];
            }
        }

        if ($secoes === []) {
            $secoes[] = [
                'titulo' => 'Histórico de Proprietários',
                'emoji' => '👤',
                'largura' => 'col-12',
                'icone' => 'fas fa-users',
                'campos' => ['Situação' => 'Nenhum histórico retornado para a placa informada.'],
            ];
        }

        return [
            'titulo' => 'Histórico de Proprietários Avançado',
            'secoes' => $secoes,
            'raw' => $result,
            'meta' => $meta,
        ];
    }
}

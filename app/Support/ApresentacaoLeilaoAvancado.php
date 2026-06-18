<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoLeilaoAvancado
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'leilao_avancado';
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
        $leilao = self::bloco($result, 'leilao');
        $secoes = [];

        if ($leilao === []) {
            $leilao = $result;
        }

        foreach ($leilao as $chave => $base) {
            if (! is_array($base)) {
                if (is_scalar($base) && trim((string) $base) !== '') {
                    $secoes[] = [
                        'titulo' => (string) $chave,
                        'emoji' => '🔨',
                        'largura' => 'col-12',
                        'icone' => 'fas fa-gavel',
                        'campos' => [(string) $chave => (string) $base],
                    ];
                }

                continue;
            }

            $campos = self::filtrarCampos([
                'Placa' => self::campo($base, ['placa']) ?? self::campo($meta, ['campo', 'placa']),
                'Chassi' => self::campo($base, ['chassi']),
                'Município' => self::campo($base, ['municipio']),
                'Marca/Modelo' => self::campo($base, ['marca_modelo', 'modelo', 'marca']),
                'Ano Modelo' => self::campo($base, ['ano_modelo', 'anomodelo']),
                'Ano Fabricação' => self::campo($base, ['ano_fabricacao', 'anofabricacao']),
                'Consta em Leilão' => self::campo($base, ['consta_leilao']),
                'Cor' => self::campo($base, ['cor']),
                'Combustível' => self::campo($base, ['combustivel']),
                'Tipo de Veículo' => self::campo($base, ['tipo_veiculo', 'tipoveiculo']),
            ]);

            if ($campos === []) {
                continue;
            }

            $titulo = is_string($chave) ? strtoupper(str_replace('_', ' ', $chave)) : 'Base de Leilão';

            $secoes[] = [
                'titulo' => $titulo,
                'emoji' => '🔨',
                'largura' => 'col-12',
                'icone' => 'fas fa-gavel',
                'campos' => $campos,
            ];
        }

        if ($secoes === []) {
            $secoes[] = [
                'titulo' => 'Leilão Avançado',
                'emoji' => '🔨',
                'largura' => 'col-12',
                'icone' => 'fas fa-gavel',
                'campos' => [
                    'Placa' => self::valorOuNaoInformado(self::campo($meta, ['campo', 'placa'])),
                    'Request UID' => self::valorOuNaoInformado(self::campo($meta, ['request_uid'])),
                    'Situação' => 'Nenhum registro de leilão retornado.',
                ],
            ];
        }

        return [
            'titulo' => 'Leilão Avançado',
            'secoes' => $secoes,
            'raw' => $result,
            'meta' => $meta,
        ];
    }
}

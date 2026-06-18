<?php

namespace App\Support;

class ApresentacaoComunicacaoVenda
{
    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'comunicacao_venda';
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
        $comunicacao = self::bloco($result, 'comunicacao_de_vendas');
        $restricoes = self::bloco($result, 'restricoes_e_impedimentos');
        $veiculo = self::bloco($result, 'dados_do_veiculo');

        $campos = [
            'Placa' => self::valorOuNaoInformado(
                self::campo($veiculo, ['placa']) ?? self::campo($meta, ['campo', 'placa'])
            ),
            'Situação da Comunicação de Venda' => self::valorOuNaoInformado(
                self::campo($comunicacao, ['comunicacaodevendas', 'comunicacao_de_vendas', 'situacao'])
            ),
            'Data da Comunicação' => self::valorOuNaoInformado(
                self::campo($comunicacao, ['datacomunicacao', 'data_comunicacao'])
            ),
            'Data da Venda' => self::valorOuNaoInformado(
                self::campo($comunicacao, ['datadevendas', 'data_venda', 'datavenda'])
            ),
            'Comunicado de Venda' => self::valorOuNaoInformado(
                self::campo($restricoes, ['comunicado_venda'])
            ),
            'Request UID' => self::valorOuNaoInformado(
                self::campo($meta, ['request_uid'])
            ),
        ];

        return [
            'secoes' => [[
                'titulo' => 'Comunicação de Venda',
                'emoji' => '📢',
                'largura' => 'col-12',
                'icone' => 'fas fa-bullhorn',
                'campos' => $campos,
            ]],
            'raw' => $result,
            'meta' => $meta,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(array $dados): string
    {
        $linhas = ['=== COMUNICAÇÃO DE VENDA ==='];

        foreach ($dados['secoes'] ?? [] as $secao) {
            $linhas[] = '';
            $emoji = $secao['emoji'] ?? '';
            $linhas[] = trim("{$emoji} " . strtoupper($secao['titulo']));

            foreach ($secao['campos'] as $label => $valor) {
                $linhas[] = "{$label}: {$valor}";
            }
        }

        return implode("\n", $linhas);
    }

    private static function valorOuNaoInformado(?string $valor): string
    {
        if ($valor === null || trim($valor) === '') {
            return 'Não informado';
        }

        return $valor;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private static function bloco(array $raw, string $chave): array
    {
        $valor = $raw[$chave] ?? [];

        return is_array($valor) ? $valor : [];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $chaves
     */
    private static function campo(array $raw, array $chaves): ?string
    {
        foreach ($chaves as $chave) {
            if (! array_key_exists($chave, $raw)) {
                continue;
            }

            $valor = $raw[$chave];

            if ($valor === null || $valor === '') {
                continue;
            }

            if (is_array($valor)) {
                $texto = json_encode($valor, JSON_UNESCAPED_UNICODE);

                if ($texto !== false && $texto !== '[]' && $texto !== '{}') {
                    return $texto;
                }

                continue;
            }

            $texto = trim((string) $valor);

            if ($texto !== '') {
                return $texto;
            }
        }

        return null;
    }
}

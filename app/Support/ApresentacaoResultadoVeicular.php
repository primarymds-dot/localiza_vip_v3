<?php

namespace App\Support;

class ApresentacaoResultadoVeicular
{
    public static function ehModuloVeicular(string $modulo): bool
    {
        if (ConsultaVeiculoLocal::ehModulo($modulo)) {
            return true;
        }

        $modulo = strtolower(trim($modulo));

        if (ModulosVeiculares::ehModulo($modulo)) {
            return true;
        }

        return in_array($modulo, ['veicular'], true);
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $dados2): ?array
    {
        $resultados = $dados2['resultados'] ?? [];

        if (! is_array($resultados) || ! isset($resultados[0]) || ! is_array($resultados[0])) {
            return null;
        }

        return self::normalizar($resultados[0]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalizar(array $raw): array
    {
        $camposPrincipais = self::filtrarCampos([
            'Placa' => self::campo($raw, ['placa']),
            'Chassi' => self::campo($raw, ['chassi']),
            'Renavam' => self::campo($raw, ['renavam']),
            'Marca/Modelo' => self::campo($raw, ['marca_modelo', 'marca/modelo', 'marca', 'modelo']),
            'Ano Fabricação' => self::campo($raw, ['ano_fabricacao', 'ano_fab', 'anofabricacao']),
            'Ano Modelo' => self::campo($raw, ['ano_modelo', 'anomodelo']),
            'Combustível' => self::campo($raw, ['combustivel']),
            'Motor' => self::campo($raw, ['motor']),
            'Potência' => self::campo($raw, ['potencia', 'potência']),
            'Cor' => self::campo($raw, ['cor_veiculo', 'cor']),
        ]);

        $secoes = [
            [
                'titulo' => 'Dados do Veículo',
                'emoji' => '🚗',
                'largura' => 'col-12',
                'icone' => 'fas fa-car',
                'campos' => $camposPrincipais,
            ],
            [
                'titulo' => 'Localização',
                'emoji' => '📍',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-map-marker-alt',
                'campos' => self::filtrarCampos([
                    'Município' => self::campo($raw, ['municipio', 'município']),
                    'UF' => self::campo($raw, ['uf', 'estado']),
                ]),
            ],
            [
                'titulo' => 'Situação',
                'emoji' => '📋',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-clipboard-check',
                'campos' => self::filtrarCampos([
                    'Situação Veículo' => self::campo($raw, ['situacao_veiculo', 'situação_veículo', 'situacao']),
                    'Situação Chassi' => self::campo($raw, ['situacao_chassi', 'situação_chassi']),
                ]),
            ],
            [
                'titulo' => 'Informações Técnicas',
                'emoji' => '⚙️',
                'largura' => 'col-12',
                'icone' => 'fas fa-cogs',
                'campos' => self::filtrarCampos([
                    'Tipo Veículo' => self::campo($raw, ['tipo_veiculo', 'tipo_veículo', 'tipoveiculo']),
                    'Espécie Veículo' => self::campo($raw, ['especie_veiculo', 'espécie_veículo', 'especie']),
                    'Quantidade Passageiros' => self::campo($raw, ['quantidade_passageiros', 'qtd_passageiros', 'passageiros']),
                    'Cilindradas' => self::campo($raw, ['cilindradas', 'cilindrada']),
                    'Capacidade de Tração' => self::campo($raw, ['capacidade_tracao', 'capacidade_tração', 'capacidade_maxima_tracao']),
                ]),
            ],
        ];

        $extras = self::camposExtras($raw);

        if ($extras !== []) {
            $secoes[] = [
                'titulo' => 'Demais Informações',
                'emoji' => '📄',
                'largura' => 'col-12',
                'icone' => 'fas fa-list',
                'campos' => $extras,
            ];
        }

        return [
            'secoes' => array_values(array_filter(
                $secoes,
                fn (array $secao) => count($secao['campos']) > 0
            )),
            'raw' => $raw,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(array $dados): string
    {
        $linhas = ['=== FICHA DO VEÍCULO ==='];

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

            $texto = trim((string) $valor);

            if ($texto !== '') {
                return $texto;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string|null>  $campos
     * @return array<string, string>
     */
    private static function filtrarCampos(array $campos): array
    {
        return array_filter(
            $campos,
            fn ($valor) => $valor !== null && $valor !== ''
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, string>
     */
    private static function camposExtras(array $raw): array
    {
        $chavesMapeadas = [
            'placa', 'chassi', 'renavam', 'marca_modelo', 'marca/modelo', 'marca', 'modelo',
            'ano_fabricacao', 'ano_fab', 'anofabricacao', 'ano_modelo', 'anomodelo',
            'combustivel', 'motor', 'potencia', 'potência', 'cor_veiculo', 'cor',
            'municipio', 'município', 'uf', 'estado',
            'situacao_veiculo', 'situação_veículo', 'situacao', 'situacao_chassi', 'situação_chassi',
            'tipo_veiculo', 'tipo_veículo', 'tipoveiculo', 'especie_veiculo', 'espécie_veículo', 'especie',
            'quantidade_passageiros', 'qtd_passageiros', 'passageiros',
            'cilindradas', 'cilindrada', 'capacidade_tracao', 'capacidade_tração', 'capacidade_maxima_tracao',
        ];

        $extras = [];

        foreach ($raw as $chave => $valor) {
            if (! is_string($chave) && ! is_int($chave)) {
                continue;
            }

            $chaveNormalizada = strtolower((string) $chave);

            if (in_array($chaveNormalizada, $chavesMapeadas, true)) {
                continue;
            }

            if ($valor === null || $valor === '') {
                continue;
            }

            if (is_array($valor) || is_object($valor)) {
                $valor = json_encode($valor, JSON_UNESCAPED_UNICODE);
            }

            $texto = trim((string) $valor);

            if ($texto === '') {
                continue;
            }

            $extras[self::rotuloCampo((string) $chave)] = $texto;
        }

        ksort($extras);

        return $extras;
    }

    private static function rotuloCampo(string $chave): string
    {
        $limpo = str_replace(['_', '-'], ' ', trim($chave));

        return mb_convert_case($limpo, MB_CASE_TITLE, 'UTF-8');
    }
}

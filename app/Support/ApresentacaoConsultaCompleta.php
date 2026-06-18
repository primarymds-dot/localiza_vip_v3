<?php

namespace App\Support;

class ApresentacaoConsultaCompleta
{
    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'completa';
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
        $veiculo = self::bloco($result, 'dados_do_veiculo');
        $tecnicas = self::bloco($result, 'informacoes_tecnicas_e_adicionais');
        $restricoes = self::bloco($result, 'restricoes_e_impedimentos');
        $debitos = self::bloco($result, 'debitos_estaduais');
        $proprietario = self::bloco($result, 'proprietario_s_');
        $gravame = is_array($restricoes['intencao_de_financiamento'] ?? null)
            ? $restricoes['intencao_de_financiamento']
            : [];
        $comunicacao = self::bloco($result, 'comunicacao_de_vendas');

        $secoes = [
            [
                'titulo' => 'Dados do Veículo',
                'emoji' => '🚗',
                'largura' => 'col-12',
                'icone' => 'fas fa-car',
                'campos' => self::filtrarCampos([
                    'Placa' => self::campo($veiculo, ['placa']) ?? self::campo($meta, ['campo', 'placa']),
                    'Chassi' => self::campo($veiculo, ['chassi']),
                    'Renavam' => self::campo($veiculo, ['renavam']),
                    'Marca' => self::campo($veiculo, ['marca']),
                    'Modelo' => self::campo($veiculo, ['modelo']),
                    'Ano Fabricação' => self::campo($veiculo, ['anofabricacao', 'ano_fabricacao', 'ano_fab']),
                    'Ano Modelo' => self::campo($veiculo, ['anomodelo', 'ano_modelo']),
                    'Cor' => self::campo($veiculo, ['cor']),
                    'Combustível' => self::campo($veiculo, ['combustivel']),
                    'Tipo' => self::campo($veiculo, ['tipoveiculo', 'tipo_veiculo']),
                    'Município' => self::campo($veiculo, ['municipio']),
                    'UF' => self::campo($veiculo, ['uf']),
                    'Origem Emplacamento' => self::campo($veiculo, ['origem_de_emplacamento']),
                ]),
            ],
            [
                'titulo' => 'Proprietário',
                'emoji' => '👤',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-user',
                'campos' => self::filtrarCampos([
                    'Proprietário Atual' => self::campo($proprietario, ['proprietario_atual', 'proprietario']),
                    'Documento' => self::campo($proprietario, ['documento', 'cpf_cnpj']),
                ]),
            ],
            [
                'titulo' => 'Informações Técnicas',
                'emoji' => '⚙️',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-cogs',
                'campos' => self::filtrarCampos([
                    'Motor' => self::campo($tecnicas, ['motor']),
                    'Potência' => self::campo($tecnicas, ['potencia']),
                    'Cilindradas' => self::campo($tecnicas, ['cilindradas']),
                    'Espécie' => self::campo($tecnicas, ['especie']),
                    'Categoria' => self::campo($tecnicas, ['categoria']),
                    'Carroceria' => self::campo($tecnicas, ['carroceria']),
                    'Procedência' => self::campo($tecnicas, ['procedencia']),
                    'Situação do Chassi' => self::campo($tecnicas, ['situacaodochassi', 'situacao_chassi']),
                ]),
            ],
            [
                'titulo' => 'Débitos',
                'emoji' => '💰',
                'largura' => 'col-12',
                'icone' => 'fas fa-file-invoice-dollar',
                'campos' => self::filtrarCampos([
                    'IPVA' => self::campo($debitos, ['debitosdeipva', 'ipva']),
                    'Licenciamento' => self::campo($debitos, ['debitosdelicenciamento', 'licenciamento']),
                    'DPVAT' => self::campo($debitos, ['debitosdedpvat', 'dpvat']),
                    'Multas' => self::campo($debitos, ['debitosdemultas', 'multas']),
                    'Multas DETRAN' => self::campo($debitos, ['multasdetran']),
                    'Multas Municipais' => self::campo($debitos, ['multasmunicipais']),
                    'Multas RENAINF' => self::campo($debitos, ['multasrenainf']),
                    'Data Licenciamento' => self::campo($debitos, ['datalicenciamento']),
                    'Exercício Licenciamento' => self::campo($debitos, ['exerciciolicenciamento']),
                ]),
            ],
            [
                'titulo' => 'Restrições',
                'emoji' => '📋',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-clipboard-check',
                'campos' => self::filtrarCampos([
                    'Situação do Veículo' => self::campo($restricoes, ['situacao_veiculo', 'situacao']),
                    'Restrições' => self::campo($restricoes, ['restricoes']),
                    'Comunicação de Vendas' => self::campo($comunicacao, ['comunicacaodevendas', 'comunicacao_de_vendas']),
                ]),
            ],
            [
                'titulo' => 'Gravame',
                'emoji' => '🔒',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-lock',
                'campos' => self::filtrarCampos([
                    'Restrição Financeira' => self::campo($gravame, ['restricaofinanceira']),
                    'Agente Financeiro' => self::campo($gravame, ['agente']),
                    'Nome do Financiado' => self::campo($gravame, ['nomedofinanciado', 'nome_financiado']),
                    'Documento Financiado' => self::campo($gravame, ['documentofinanciado']),
                    'Nº Contrato' => self::campo($gravame, ['ncontrato', 'numero_contrato']),
                    'Data Inclusão' => self::campo($gravame, ['datainclusao']),
                ]),
            ],
            [
                'titulo' => 'Roubo e Furto',
                'emoji' => '🚨',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-exclamation-triangle',
                'campos' => self::filtrarCampos([
                    'Situação' => self::campo($restricoes, ['roubo_e_furto', 'roubo_furto']),
                ]),
            ],
            [
                'titulo' => 'Leilão',
                'emoji' => '🔨',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-gavel',
                'campos' => self::filtrarCampos(self::camposDinamicos($result, ['leilao', 'leilão'])),
            ],
            [
                'titulo' => 'Sinistro',
                'emoji' => '⚠️',
                'largura' => 'col-md-6',
                'icone' => 'fas fa-car-crash',
                'campos' => self::filtrarCampos(self::camposDinamicos($result, ['sinistro'])),
            ],
        ];

        return [
            'secoes' => array_values(array_filter(
                $secoes,
                fn (array $secao) => count($secao['campos']) > 0
            )),
            'raw' => $result,
            'meta' => $meta,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(array $dados): string
    {
        $linhas = ['=== CONSULTA COMPLETA ==='];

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

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $termos
     * @return array<string, string|null>
     */
    private static function camposDinamicos(array $raw, array $termos): array
    {
        $campos = [];

        self::extrairCamposPorTermo($raw, $termos, $campos, '');

        $formatados = [];

        foreach ($campos as $chave => $valor) {
            $label = ucwords(str_replace(['_', '-'], ' ', $chave));
            $formatados[$label] = is_scalar($valor) ? (string) $valor : json_encode($valor, JSON_UNESCAPED_UNICODE);
        }

        return $formatados;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, string>  $termos
     * @param  array<string, mixed>  $saida
     */
    private static function extrairCamposPorTermo(array $dados, array $termos, array &$saida, string $prefixo): void
    {
        foreach ($dados as $chave => $valor) {
            $chaveStr = (string) $chave;
            $chaveLower = mb_strtolower($chaveStr);
            $caminho = $prefixo === '' ? $chaveStr : "{$prefixo}.{$chaveStr}";

            foreach ($termos as $termo) {
                if (str_contains($chaveLower, mb_strtolower($termo))) {
                    if (is_scalar($valor) && trim((string) $valor) !== '') {
                        $saida[$caminho] = $valor;
                    } elseif (is_array($valor) && $valor !== []) {
                        $saida[$caminho] = $valor;
                    }
                }
            }

            if (is_array($valor)) {
                self::extrairCamposPorTermo($valor, $termos, $saida, $caminho);
            }
        }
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
}

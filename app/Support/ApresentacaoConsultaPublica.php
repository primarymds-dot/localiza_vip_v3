<?php

namespace App\Support;

class ApresentacaoConsultaPublica
{
    public static function modulosPainel(): array
    {
        return ['cep', 'cnpj', 'ip'];
    }

    public static function ehModuloPublicoPainel(string $modulo): bool
    {
        return in_array(strtolower(trim($modulo)), self::modulosPainel(), true);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalizarCep(array $raw): array
    {
        return self::somentePreenchidos([
            'cep' => self::formatarCep(self::campo($raw, ['cep'])),
            'logradouro' => self::campo($raw, ['logradouro']),
            'complemento' => self::campo($raw, ['complemento']),
            'unidade' => self::campo($raw, ['unidade']),
            'bairro' => self::campo($raw, ['bairro']),
            'localidade' => self::campo($raw, ['localidade', 'cidade']),
            'uf' => self::campo($raw, ['uf']),
            'estado' => self::campo($raw, ['estado']),
            'regiao' => self::campo($raw, ['regiao']),
            'ibge' => self::campo($raw, ['ibge']),
            'gia' => self::campo($raw, ['gia']),
            'ddd' => self::campo($raw, ['ddd']),
            'siafi' => self::campo($raw, ['siafi']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalizarCnpj(array $raw): array
    {
        return self::somentePreenchidos([
            'cnpj' => self::formatarCnpj(self::campo($raw, ['cnpj'])),
            'razao_social' => self::campo($raw, ['razao_social']),
            'nome_fantasia' => self::campo($raw, ['nome_fantasia']),
            'descricao_situacao_cadastral' => self::campo($raw, ['descricao_situacao_cadastral']),
            'data_situacao_cadastral' => self::campo($raw, ['data_situacao_cadastral']),
            'natureza_juridica' => self::campo($raw, ['natureza_juridica']),
            'descricao_tipo_de_logradouro' => self::campo($raw, ['descricao_tipo_de_logradouro']),
            'logradouro' => self::campo($raw, ['logradouro']),
            'numero' => self::campo($raw, ['numero']),
            'complemento' => self::campo($raw, ['complemento']),
            'bairro' => self::campo($raw, ['bairro']),
            'municipio' => self::campo($raw, ['municipio']),
            'uf' => self::campo($raw, ['uf']),
            'cep' => self::formatarCep(self::campo($raw, ['cep'])),
            'ddd_telefone_1' => self::campo($raw, ['ddd_telefone_1']),
            'ddd_telefone_2' => self::campo($raw, ['ddd_telefone_2']),
            'email' => self::campo($raw, ['email']),
            'porte' => self::campo($raw, ['porte']),
            'capital_social' => self::campo($raw, ['capital_social']),
            'data_inicio_atividade' => self::campo($raw, ['data_inicio_atividade']),
            'cnae_fiscal_descricao' => self::campo($raw, ['cnae_fiscal_descricao']),
            'descricao_identificador_matriz_filial' => self::campo($raw, ['descricao_identificador_matriz_filial']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalizarIp(array $raw): array
    {
        return self::somentePreenchidos([
            'query' => self::campo($raw, ['query', 'ip']),
            'country' => self::campo($raw, ['country']),
            'countryCode' => self::campo($raw, ['countryCode']),
            'regionName' => self::campo($raw, ['regionName', 'region']),
            'city' => self::campo($raw, ['city']),
            'zip' => self::campo($raw, ['zip', 'cep']),
            'lat' => self::campo($raw, ['lat']),
            'lon' => self::campo($raw, ['lon']),
            'timezone' => self::campo($raw, ['timezone']),
            'isp' => self::campo($raw, ['isp']),
            'org' => self::campo($raw, ['org']),
            'as' => self::campo($raw, ['as']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $dados2): ?array
    {
        $modulo = strtolower(trim((string) ($dados2['modulo'] ?? '')));
        $dados = $dados2['dados'] ?? null;

        if (is_array($dados) && $dados !== []) {
            return [
                'modulo' => $modulo,
                'campo' => $dados2['campo'] ?? '',
                'tipo' => $dados2['tipo'] ?? 'publico',
                'dados' => $dados,
            ];
        }

        $raw = $dados2['raw'] ?? null;

        if (! is_array($raw) || $raw === []) {
            return null;
        }

        $normalizado = match ($modulo) {
            'cep' => self::normalizarCep($raw),
            'cnpj' => self::normalizarCnpj($raw),
            'ip' => self::normalizarIp($raw),
            default => [],
        };

        if ($normalizado === []) {
            return null;
        }

        return [
            'modulo' => $modulo,
            'campo' => $dados2['campo'] ?? '',
            'tipo' => $dados2['tipo'] ?? 'publico',
            'dados' => $normalizado,
            'raw' => $raw,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(string $modulo, array $dados): string
    {
        return match (strtolower($modulo)) {
            'cep' => self::textoCep($dados),
            'cnpj' => self::textoCnpj($dados),
            'ip' => self::textoIp($dados),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<int, array{secao: string, campos: array<string, string>}>
     */
    public static function secoesParaPdf(string $modulo, array $dados): array
    {
        return match (strtolower($modulo)) {
            'cep' => [
                ['secao' => 'Endereço', 'campos' => self::filtrarLabels([
                    'CEP' => $dados['cep'] ?? null,
                    'Logradouro' => $dados['logradouro'] ?? null,
                    'Complemento' => $dados['complemento'] ?? null,
                    'Unidade' => $dados['unidade'] ?? null,
                    'Bairro' => $dados['bairro'] ?? null,
                ])],
                ['secao' => 'Localização', 'campos' => self::filtrarLabels([
                    'Cidade' => $dados['localidade'] ?? null,
                    'UF' => $dados['uf'] ?? null,
                    'Estado' => $dados['estado'] ?? null,
                    'Região' => $dados['regiao'] ?? null,
                ])],
                ['secao' => 'Referência', 'campos' => self::filtrarLabels([
                    'IBGE' => $dados['ibge'] ?? null,
                    'DDD' => $dados['ddd'] ?? null,
                    'SIAFI' => $dados['siafi'] ?? null,
                ])],
            ],
            'cnpj' => [
                ['secao' => 'Identificação', 'campos' => self::filtrarLabels([
                    'CNPJ' => $dados['cnpj'] ?? null,
                    'Razão Social' => $dados['razao_social'] ?? null,
                    'Nome Fantasia' => $dados['nome_fantasia'] ?? null,
                ])],
                ['secao' => 'Situação', 'campos' => self::filtrarLabels([
                    'Situação Cadastral' => $dados['descricao_situacao_cadastral'] ?? null,
                    'Data Situação' => $dados['data_situacao_cadastral'] ?? null,
                    'Porte' => $dados['porte'] ?? null,
                    'Atividade' => $dados['cnae_fiscal_descricao'] ?? null,
                ])],
                ['secao' => 'Endereço', 'campos' => self::filtrarLabels([
                    'Logradouro' => trim(($dados['descricao_tipo_de_logradouro'] ?? '') . ' ' . ($dados['logradouro'] ?? '') . ', ' . ($dados['numero'] ?? '')),
                    'Complemento' => $dados['complemento'] ?? null,
                    'Bairro' => $dados['bairro'] ?? null,
                    'Município / UF' => trim(($dados['municipio'] ?? '') . ' / ' . ($dados['uf'] ?? ''), ' /'),
                    'CEP' => $dados['cep'] ?? null,
                ])],
                ['secao' => 'Contato', 'campos' => self::filtrarLabels([
                    'Telefone 1' => $dados['ddd_telefone_1'] ?? null,
                    'Telefone 2' => $dados['ddd_telefone_2'] ?? null,
                    'E-mail' => $dados['email'] ?? null,
                    'Início Atividade' => $dados['data_inicio_atividade'] ?? null,
                ])],
            ],
            'ip' => [
                ['secao' => 'Endereço IP', 'campos' => self::filtrarLabels([
                    'IP consultado' => $dados['query'] ?? null,
                ])],
                ['secao' => 'Localização', 'campos' => self::filtrarLabels([
                    'País' => isset($dados['country'], $dados['countryCode']) ? "{$dados['country']} ({$dados['countryCode']})" : ($dados['country'] ?? null),
                    'Região' => $dados['regionName'] ?? null,
                    'Cidade' => $dados['city'] ?? null,
                    'CEP' => $dados['zip'] ?? null,
                ])],
                ['secao' => 'Coordenadas', 'campos' => self::filtrarLabels([
                    'Latitude' => $dados['lat'] ?? null,
                    'Longitude' => $dados['lon'] ?? null,
                    'Fuso horário' => $dados['timezone'] ?? null,
                ])],
                ['secao' => 'Rede', 'campos' => self::filtrarLabels([
                    'ISP' => $dados['isp'] ?? null,
                    'Organização' => $dados['org'] ?? null,
                    'ASN' => $dados['as'] ?? null,
                ])],
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private static function textoCep(array $d): string
    {
        $linhas = ['=== CONSULTA CEP ==='];

        foreach ($d as $label => $valor) {
            $linhas[] = self::labelCep($label) . ': ' . $valor;
        }

        return implode("\n", $linhas);
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private static function textoCnpj(array $d): string
    {
        $linhas = ['=== CONSULTA CNPJ ==='];

        foreach ($d as $label => $valor) {
            $linhas[] = self::labelCnpj($label) . ': ' . $valor;
        }

        return implode("\n", $linhas);
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private static function textoIp(array $d): string
    {
        $linhas = ['=== CONSULTA IP ==='];

        foreach ($d as $label => $valor) {
            $linhas[] = self::labelIp($label) . ': ' . $valor;
        }

        return implode("\n", $linhas);
    }

    private static function labelCep(string $key): string
    {
        return match ($key) {
            'localidade' => 'Cidade',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    private static function labelCnpj(string $key): string
    {
        return match ($key) {
            'descricao_situacao_cadastral' => 'Situação',
            'cnae_fiscal_descricao' => 'Atividade',
            'ddd_telefone_1' => 'Telefone',
            'data_inicio_atividade' => 'Início Atividade',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    private static function labelIp(string $key): string
    {
        return match ($key) {
            'query' => 'IP',
            'countryCode' => 'Código País',
            'regionName' => 'Região',
            'zip' => 'CEP',
            'lat' => 'Latitude',
            'lon' => 'Longitude',
            'timezone' => 'Fuso horário',
            'isp' => 'ISP',
            'org' => 'Organização',
            'as' => 'ASN',
            default => ucfirst($key),
        };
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
    private static function somentePreenchidos(array $campos): array
    {
        return array_filter(
            $campos,
            fn ($valor) => $valor !== null && $valor !== '' && $valor !== '—'
        );
    }

    /**
     * @param  array<string, string|null>  $campos
     * @return array<string, string>
     */
    private static function filtrarLabels(array $campos): array
    {
        return array_filter(
            $campos,
            fn ($valor) => filled($valor) && trim((string) $valor) !== '' && trim((string) $valor) !== '—'
        );
    }

    private static function formatarCnpj(?string $cnpj): ?string
    {
        if ($cnpj === null || $cnpj === '') {
            return null;
        }

        $dig = preg_replace('/\D/', '', $cnpj) ?? '';

        if (strlen($dig) !== 14) {
            return $cnpj;
        }

        return preg_replace(
            '/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/',
            '$1.$2.$3/$4-$5',
            $dig
        ) ?? $dig;
    }

    private static function formatarCep(?string $cep): ?string
    {
        if ($cep === null || $cep === '') {
            return null;
        }

        $dig = preg_replace('/\D/', '', $cep) ?? '';

        if (strlen($dig) !== 8) {
            return $cep;
        }

        return substr($dig, 0, 5) . '-' . substr($dig, 5);
    }
}

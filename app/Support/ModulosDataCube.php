<?php

namespace App\Support;

class ModulosDataCube
{
    /**
     * @return array<string, array{titulo: string, descricao: string, ordem: int, icone: string}>
     */
    public static function catalogo(): array
    {
        return [
            'dados_cadastrais' => [
                'titulo' => 'Dados Cadastrais',
                'descricao' => 'Consulte dados cadastrais oficiais de pessoa física pelo CPF.',
                'ordem' => 200,
                'icone' => 'cpf.svg',
            ],
            'vinculos_empresariais' => [
                'titulo' => 'Vínculos Empresariais',
                'descricao' => 'Verifique empresas vinculadas a um CPF.',
                'ordem' => 201,
                'icone' => 'cnpj.svg',
            ],
            'situacao_cpf' => [
                'titulo' => 'Situação Cadastral CPF',
                'descricao' => 'Consulte a situação cadastral do CPF na Receita Federal.',
                'ordem' => 202,
                'icone' => 'cpf.svg',
            ],
            'situacao_cnpj' => [
                'titulo' => 'Situação Cadastral CNPJ',
                'descricao' => 'Consulte a situação cadastral do CNPJ na Receita Federal.',
                'ordem' => 203,
                'icone' => 'cnpj.svg',
            ],
            'localizacao_telefone' => [
                'titulo' => 'Localização por Telefone',
                'descricao' => 'Localize pessoas a partir do número de telefone com DDD.',
                'ordem' => 204,
                'icone' => 'telefone.svg',
            ],
            'score' => [
                'titulo' => 'Score',
                'descricao' => 'Consulte score de crédito e restrições por CPF ou CNPJ.',
                'ordem' => 205,
                'icone' => 'cpf.svg',
            ],
            'protestos' => [
                'titulo' => 'Protestos',
                'descricao' => 'Consulte protestos em cartório por CPF ou CNPJ.',
                'ordem' => 206,
                'icone' => 'cpf.svg',
            ],
            'processos_judiciais' => [
                'titulo' => 'Processos Judiciais',
                'descricao' => 'Consulte ações cíveis e processos judiciais por CPF ou CNPJ.',
                'ordem' => 207,
                'icone' => 'cpf.svg',
            ],
            'mandados_cnj' => [
                'titulo' => 'Mandados CNJ',
                'descricao' => 'Consulte mandados de prisão no CNJ pelo CPF.',
                'ordem' => 208,
                'icone' => 'cpf.svg',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::catalogo());
    }

    public static function ehModulo(string $modulo): bool
    {
        return array_key_exists(strtolower(trim($modulo)), self::catalogo());
    }

    public static function tituloPadrao(?string $slug): ?string
    {
        $slug = strtolower(trim((string) $slug));

        return self::catalogo()[$slug]['titulo'] ?? null;
    }

    public static function descricaoPadrao(?string $slug): ?string
    {
        $slug = strtolower(trim((string) $slug));

        return self::catalogo()[$slug]['descricao'] ?? null;
    }

    public static function iconePadrao(?string $slug): ?string
    {
        $slug = strtolower(trim((string) $slug));

        return self::catalogo()[$slug]['icone'] ?? null;
    }
}

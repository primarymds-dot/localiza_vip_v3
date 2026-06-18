<?php

namespace App\Support;

class ModulosVeiculares
{
    /**
     * Catálogo dos módulos veiculares com metadados padrão.
     *
     * @return array<string, array{titulo: string, descricao: string, ordem: int, icone: string}>
     */
    public static function catalogo(): array
    {
        return [
            'placa' => [
                'titulo' => 'Consulta por Placa',
                'descricao' => 'Consulte dados completos do veículo informando a placa.',
                'ordem' => 100,
                'icone' => 'placa.svg',
            ],
            'completa' => [
                'titulo' => 'Consulta Completa',
                'descricao' => 'Consulta consolidada por placa com dados veiculares, débitos, restrições e gravame.',
                'ordem' => 101,
                'icone' => 'completa.svg',
            ],
            'fipe' => [
                'titulo' => 'FIPE',
                'descricao' => 'Consulte o valor de mercado do veículo conforme tabela FIPE.',
                'ordem' => 102,
                'icone' => 'fipe.svg',
            ],
            'debitos_restricoes' => [
                'titulo' => 'Débitos e Restrições',
                'descricao' => 'Verifique débitos pendentes e restrições administrativas ou judiciais.',
                'ordem' => 103,
                'icone' => 'debitos.svg',
            ],
            'comunicacao_venda' => [
                'titulo' => 'Comunicação de Venda',
                'descricao' => 'Consulte a situação de comunicação de venda registrada para o veículo.',
                'ordem' => 104,
                'icone' => 'comunicacao-venda.svg',
            ],
            'roubo_furto' => [
                'titulo' => 'Roubo e Furto',
                'descricao' => 'Consulte registros de roubo, furto e ocorrências policiais do veículo.',
                'ordem' => 105,
                'icone' => 'roubo.svg',
            ],
            'gravame' => [
                'titulo' => 'Gravame',
                'descricao' => 'Verifique alienação fiduciária, leasing e outros gravames registrados.',
                'ordem' => 106,
                'icone' => 'gravame.svg',
            ],
            'leilao' => [
                'titulo' => 'Leilão',
                'descricao' => 'Consulte histórico de passagem do veículo por leilões.',
                'ordem' => 107,
                'icone' => 'leilao.svg',
            ],
            'sinistro' => [
                'titulo' => 'Sinistro',
                'descricao' => 'Verifique registros de sinistro e indenização integral do veículo.',
                'ordem' => 108,
                'icone' => 'sinistro.svg',
            ],
            'historico_proprietarios' => [
                'titulo' => 'Histórico de Proprietários',
                'descricao' => 'Consulte a linha do tempo de proprietários anteriores do veículo.',
                'ordem' => 109,
                'icone' => 'historico-proprietarios.svg',
            ],
            'renavam' => [
                'titulo' => 'Consulta por Renavam',
                'descricao' => 'Consulte dados do veículo informando o número do Renavam.',
                'ordem' => 110,
                'icone' => 'renavam.svg',
            ],
            'chassi' => [
                'titulo' => 'Consulta por Chassi',
                'descricao' => 'Consulte dados completos do veículo informando o chassi.',
                'ordem' => 111,
                'icone' => 'chassi.svg',
            ],
            'recall' => [
                'titulo' => 'Recall',
                'descricao' => 'Verifique campanhas de recall e pendências de fabricante do veículo.',
                'ordem' => 112,
                'icone' => 'recall.svg',
            ],
            'gravame_completo' => [
                'titulo' => 'Gravame Completo',
                'descricao' => 'Consulta nacional detalhada de gravames e restrições financeiras do veículo.',
                'ordem' => 113,
                'icone' => 'gravame-completo.svg',
            ],
            'historico_proprietarios_avancado' => [
                'titulo' => 'Histórico de Proprietários Avançado',
                'descricao' => 'Linha do tempo detalhada de proprietários anteriores do veículo.',
                'ordem' => 114,
                'icone' => 'historico-proprietarios.svg',
            ],
            'leilao_avancado' => [
                'titulo' => 'Leilão Avançado',
                'descricao' => 'Consulta avançada de passagem do veículo por bases de leilão.',
                'ordem' => 115,
                'icone' => 'leilao-avancado.svg',
            ],
            'debitos_estaduais' => [
                'titulo' => 'Débitos Estaduais',
                'descricao' => 'Consulte débitos estaduais do veículo a partir da base BIN Estadual.',
                'ordem' => 116,
                'icone' => 'debitos-estaduais.svg',
            ],
            'decodificacao_atpve' => [
                'titulo' => 'Decodificação ATPVe',
                'descricao' => 'Decodifique o QR Code do ATPVe informando a imagem em Base64.',
                'ordem' => 117,
                'icone' => 'decodificacao-atpve.svg',
            ],
            'registro_comunicacao_venda' => [
                'titulo' => 'Registro de Comunicação de Venda',
                'descricao' => 'Registre comunicação de venda na base nacional (JSON com dados do veículo, vendedor e comprador).',
                'ordem' => 118,
                'icone' => 'registro-comunicacao-venda.svg',
            ],
            'cancelamento_comunicacao_venda' => [
                'titulo' => 'Cancelamento de Comunicação de Venda',
                'descricao' => 'Cancele comunicação de venda informando placa, RENAVAM e número da transação.',
                'ordem' => 119,
                'icone' => 'cancelamento-comunicacao-venda.svg',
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

    public static function mensagemManutencao(): string
    {
        return 'Este módulo está temporariamente em manutenção. Por favor, tente novamente mais tarde.';
    }

    public static function mensagemIndisponivel(): string
    {
        return 'Esta consulta ainda não está disponível. Em breve você poderá utilizá-la aqui.';
    }
}

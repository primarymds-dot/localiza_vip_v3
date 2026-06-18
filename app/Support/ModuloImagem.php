<?php

namespace App\Support;

use Illuminate\Support\Str;

class ModuloImagem
{
    public const IMAGEM_PADRAO_DB = 'padrao.jpg';

    /**
     * @return array<string, string>
     */
    public static function arquivosPadrao(): array
    {
        return [
            'cpf' => 'cpf.svg',
            'nome' => 'nome.svg',
            'telefone' => 'telefone.svg',
            'email' => 'email.svg',
            'rg' => 'rg.svg',
            'cnh' => 'cnh.svg',
            'cep' => 'cep.svg',
            'placa' => 'placa.svg',
            'veicular' => 'placa.svg',
            'chassi' => 'chassi.svg',
            'cnpj' => 'cnpj.svg',
            'pais' => 'pais.svg',
            'ip' => 'ip.svg',
            'completa' => 'completa.svg',
            'fipe' => 'fipe.svg',
            'debitos_restricoes' => 'debitos.svg',
            'comunicacao_venda' => 'comunicacao-venda.svg',
            'gravame_completo' => 'gravame.svg',
            'historico_proprietarios_avancado' => 'historico.svg',
            'leilao_avancado' => 'leilao.svg',
            'debitos_estaduais' => 'debitos.svg',
            'decodificacao_atpve' => 'chassi.svg',
            'registro_comunicacao_venda' => 'comunicacao-venda.svg',
            'cancelamento_comunicacao_venda' => 'comunicacao-venda.svg',
            'roubo_furto' => 'roubo.svg',
            'gravame' => 'gravame.svg',
            'leilao' => 'leilao.svg',
            'sinistro' => 'sinistro.svg',
            'historico_proprietarios' => 'historico.svg',
            'renavam' => 'renavam.svg',
            'recall' => 'recall.svg',
            'dados_cadastrais' => 'cpf.svg',
            'vinculos_empresariais' => 'cnpj.svg',
            'situacao_cpf' => 'cpf.svg',
            'situacao_cnpj' => 'cnpj.svg',
            'localizacao_telefone' => 'telefone.svg',
            'score' => 'cpf.svg',
            'protestos' => 'cpf.svg',
            'processos_judiciais' => 'cpf.svg',
            'mandados_cnj' => 'cpf.svg',
        ];
    }

    public static function url(?string $nomeModulo, ?string $imgCadastrada): string
    {
        if (self::temImagemCustomizada($imgCadastrada)) {
            return asset('storage/user/' . $imgCadastrada);
        }

        $slug = Str::lower(trim((string) $nomeModulo));
        $arquivo = ModulosVeiculares::iconePadrao($slug)
            ?? ModulosDataCube::iconePadrao($slug)
            ?? self::arquivosPadrao()[$slug]
            ?? 'padrao.svg';

        return asset('assets/img/modulos/' . $arquivo);
    }

    public static function temImagemCustomizada(?string $img): bool
    {
        if ($img === null || trim($img) === '' || $img === self::IMAGEM_PADRAO_DB) {
            return false;
        }

        return is_file(public_path('storage/user/' . $img))
            || is_file(storage_path('app/public/user/' . $img));
    }
}

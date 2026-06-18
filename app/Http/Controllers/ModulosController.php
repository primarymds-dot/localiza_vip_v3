<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ModulosController extends Controller
{
    //
    public static function moduloConsulta()
    {
        return [
            'cpf', 'rg', 'nome', 'pais', 'telefone',
            'placa', 'chassi', 'cnpj', 'cep', 'email', 'cnh', 'ip',
            'completa', 'fipe', 'debitos_restricoes', 'comunicacao_venda', 'roubo_furto',
            'gravame', 'leilao', 'sinistro', 'historico_proprietarios',
            'renavam', 'recall',
            'gravame_completo', 'historico_proprietarios_avancado', 'leilao_avancado',
            'debitos_estaduais', 'decodificacao_atpve', 'registro_comunicacao_venda',
            'cancelamento_comunicacao_venda',
            'dados_cadastrais', 'vinculos_empresariais', 'situacao_cpf', 'situacao_cnpj',
            'localizacao_telefone', 'score', 'protestos', 'processos_judiciais', 'mandados_cnj',
        ];
    }

    public static function moduloApi()
    {
        return ['cpf', 'rg', 'nome', 'pais', 'telefone', 'placa', 'cnpj',  'cep', 'email', 'cnh'];
    }

    public static function permissoes(){
        return 'cpf,rg,nome,pais,telefone,placa,cnpj,cep,email,cnh';
    }
}

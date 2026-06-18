<?php

namespace App\Livewire\Traits;

trait RulesConfiguracaoTrait
{

    public function rulesUpdate()
    {
        $rules = [
            'configuracao.nome' => 'required|string|max:250',
            'configuracao.descricao' => 'required|string|max:250',
            'configuracao.razao' => 'nullable|string|max:250',
            'configuracao.cnpj' => 'nullable|max:20',
            'configuracao.email' => 'nullable|string|email|max:100',
            'configuracao.whatsapp' => 'nullable|celular_com_ddd|max:20',
            'configuracao.telefone' => 'nullable|celular_com_ddd|max:20',
            'configuracao.cep' => 'nullable|max:20',
            'configuracao.rua' => 'nullable|string|max:250',
            'configuracao.numero' => 'nullable|string|max:100',
            'configuracao.complemento' => 'nullable|string|max:200',
            'configuracao.bairro' => 'nullable|string|max:200',
            'configuracao.cidade' => 'nullable|string|max:200',
            'configuracao.uf' => 'nullable|string|max:5',
            'configuracao.facebook' => 'nullable|string|max:1000',
            'configuracao.instagram' => 'nullable|string|max:1000',
            'configuracao.google' => 'nullable|string|max:1000',
            'configuracao.twitter' => 'nullable|string|max:1000',
            'imgInput' => 'nullable|sometimes|image|mimes:jpg,jpeg,png,webp,ico|max:5120',
            'configuracao.url_api_zap' => 'nullable|string|max:1000',
            'configuracao.key_api_zap' => 'nullable|string|max:1000',
            'configuracao.acess_token_mp' => 'nullable|string|max:1000',
          
            'configuracao.tipo_recebimento' => 'required|in:Manual,Mercado Pago,Asaas',

            'configuracao.beneficiario' => 'nullable|string|max:250',
            'configuracao.tipo' => 'nullable|string|in:E-mail,Telefone,Documento,Chave',
            'configuracao.chave' => 'nullable|string|max:250',

        ];

        $renameAtributtos = $this->renameAttributesConfiguracao();

        $this->validate($rules, null, $renameAtributtos);
    }


    public function renameAttributesConfiguracao(): array
    {
        return [

            'configuracao.nome' => 'Nome',
            'configuracao.descricao' => 'Descrição',
            'configuracao.cnpj' => 'CNPJ',
            'configuracao.email' => 'E-mail',
            'configuracao.whatsapp' => 'Whatsapp',
            'configuracao.telefone' => 'Telefone',
            'configuracao.cep' => 'CEP',
            'configuracao.rua' => 'Rua',
            'configuracao.numero' => 'Número',
            'configuracao.complemento' => 'Complemento',
            'configuracao.bairro' => 'Bairro',
            'configuracao.cidade' => 'Cidade',
            'configuracao.uf' => 'UF',
            'imgInput' => 'Imagem',
            'configuracao.nome_razao' => 'nullable|string|max:250',
            'configuracao.cpf_cnpj' => 'nullable|max:20',
            'configuracao.nome_razao' => 'Nome ou Razão',
            'configuracao.cnpj' => 'CPF ou CNPJ',
            'configuracao.tipo_recebimento' => 'Tipo de recebimento',

            'configuracao.beneficiario' => 'Beneficário recebedor',
            'configuracao.tipo' => 'tipo',
            'configuracao.chave' => 'chave',
            
        ];
    }
}

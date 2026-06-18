<?php

namespace App\Livewire\Traits;

use App\Rules\MonetarioBrasileiro;

trait RulesModulosTrait
{

    public function rules()
    {
        $rules = [
            'modulo.nome' => 'required|string|max:250',
            'modulo.titulo' => 'nullable|string|max:250',
            'modulo.descricao' => 'nullable|string|max:2000',
            'modulo.ordem' => 'nullable|integer|min:0',
            'modulo.status' => 'required|in:Ativado,Desativado,Manutenção|max:250',
            'modulo.qtd_diaria' => 'nullable|integer|min:0',
            'modulo.qtd_mensal' => 'nullable|integer|min:0',
            'modulo.tipo_cobranca' => 'nullable|in:plano,prepago',
            'modulo.valor' => 'nullable|numeric|min:0',
            'imgInput4' => 'nullable|sometimes|image|max:5024',
        ];

        $renameAtributtos = $this->renameAttributesConfiguracao();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesUpdate()
    {
        $rules = [
            'modulo.titulo' => 'nullable|string|max:250',
            'modulo.descricao' => 'nullable|string|max:2000',
            'modulo.ordem' => 'nullable|integer|min:0',
            'modulo.status' => 'required|in:Ativado,Desativado,Manutenção|max:250',
            'modulo.qtd_diaria' => 'nullable|integer|min:0',
            'modulo.qtd_mensal' => 'nullable|integer|min:0',
            'modulo.tipo_cobranca' => 'nullable|in:plano,prepago',
            'modulo.valor' => 'nullable|numeric|min:0',
            'imgInput4' => 'nullable|sometimes|image|max:5024',
        ];

        $renameAtributtos = $this->renameAttributesConfiguracao();

        $this->validate($rules, null, $renameAtributtos);
    }


    public function renameAttributesConfiguracao(): array
    {
        return [

            'modulo.nome' => 'Nome',
            'modulo.titulo' => 'Título',
            'modulo.descricao' => 'Descrição',
            'modulo.ordem' => 'Ordem',
            'modulo.valor' => 'Valor',
            'modulo.status' => 'Status',
            'modulo.qtd_diaria' => 'Limite diário',
            'modulo.qtd_mensal' => 'Limite mensal',
            'modulo.tipo_cobranca' => 'Tipo de cobrança',
            'modulo.valor' => 'Custo em créditos',
        ];
    }
}

<?php

namespace App\Livewire\Traits;

use App\Rules\MonetarioBrasileiro;

trait RulesPlanosTrait
{

    public function rules()
    {
        $rules = [
            'plano.nome' => 'required|string|max:250',
            'plano.ordem' => 'required|integer',
            'plano.periodo' => 'required|integer',
            'plano.limite_consultas_diario' => 'nullable|integer|min:0',
            'plano.valor' => ['required', new MonetarioBrasileiro],
           
        ];

        $renameAtributtos = $this->renameAttributesConfiguracao();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesUpdate()
    {
        $rules = [
            'plano.nome' => 'required|string|max:250',
            'plano.ordem' => 'required|integer',
            'plano.periodo' => 'required|integer',
            'plano.limite_consultas_diario' => 'nullable|integer|min:0',
            'plano.valor' => ['required', new MonetarioBrasileiro],

        ];

        $renameAtributtos = $this->renameAttributesConfiguracao();

        $this->validate($rules, null, $renameAtributtos);
    }


    public function renameAttributesConfiguracao(): array
    {
        return [

            'plano.nome' => 'Nome',
            'plano.valor' => 'Valor',
            'plano.ordem' => 'Ordem',
            'plano.periodo' => 'Período',
            'plano.limite_consultas_diario' => 'Limite diário de consultas',
            
        ];
    }
}

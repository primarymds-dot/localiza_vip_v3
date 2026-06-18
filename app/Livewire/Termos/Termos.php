<?php

namespace App\Livewire\Termos;

use App\Models\Configuracao;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\Attributes\On;

class Termos extends Component
{
    use LivewireAlert;

    public $active = 'Termos';
    public $configuracao;

    public $preparo = "preparo";
    public $form_data = [];

    #[On('inputpreparo')]
    public function inputpreparo($data)
    {
        $this->form_data['preparo'] = $data['texto'];
    }

    public function mount(){
        $this->configuracao = Configuracao::current();
        $this->form_data[$this->preparo] = $this->configuracao->termos ?? '';
    }

    public function getContentpreparoProperty()
    {
        return $this->form_data[$this->preparo];
    }

    public function update(){
        $this->configuracao->termos = $this->form_data['preparo'];
        $this->configuracao->save();

        $this->alert('success', 'Atualizado com sucesso!');
    }

    public function render()
    {
        return view('livewire.termos.termos');
    }
}

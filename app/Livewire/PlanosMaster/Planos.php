<?php

namespace App\Livewire\PlanosMaster;

use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesPlanosTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Models\Plano;
use App\Support\ExclusaoPlano;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Intervention\Image\Facades\Image;

class Planos extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesPlanosTrait, ConversaoTrait;

    public $active = 'PlanosMaster';
    public $model;
    public $id_global;
    public $search;
    public $plano = [];
    public $imgInput4;

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('plano', 'id_global', 'model');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }


    public function store(){
        
        $this->rules();
       
        $this->plano['valor'] = $this->converte($this->plano['valor'] );
        $this->plano['limite_consultas_diario'] = max(0, (int) ($this->plano['limite_consultas_diario'] ?? 0));

        if (Schema::hasColumn('planos', 'ativo')) {
            $this->plano['ativo'] = true;
        }

        Plano::create($this->plano);

        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal()');

    }

    public function show($id)
    {
        $this->model = Plano::find($id);

        if($this->model) {
            $this->plano = $this->model->toArray();
            $this->plano['valor'] = $this->exibirConverte($this->plano['valor'] );
        }
    }

    public function update()
    {

        $this->rulesUpdate();
        
        $this->plano['valor'] = $this->converte($this->plano['valor'] );
        $this->plano['limite_consultas_diario'] = max(0, (int) ($this->plano['limite_consultas_diario'] ?? 0));

        $this->model->update($this->plano);

        $this->alert('success', 'Atualizado com Sucesso');
        $this->js('minimizarModal()');

    }

    public function deleteConfirm($id): void
    {
        $this->id_global = $id;

        $this->confirm("Deseja Realmente Deletar ?", [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'confirmed',
            'onCancelled' => 'Cancelled',
            'confirmButtonText' => 'Sim',
        ]);
    }

    #[On('confirmed')]
    public function confirmed(): void
    {
        if (! $this->id_global) {
            return;
        }

        $resultado = ExclusaoPlano::tentarExcluir((int) $this->id_global);

        if ($resultado['ok']) {
            $this->alert('success', 'Deletado com Sucesso');
        } else {
            $this->alert('error', $resultado['mensagem'] ?? ExclusaoPlano::MENSAGEM_BLOQUEIO, [
                'position' => 'center',
                'toast' => false,
                'showConfirmButton' => true,
            ]);
        }

        $this->reset('id_global');
    }

    public function inativarConfirm($id): void
    {
        $this->id_global = $id;

        $this->confirm('Deseja inativar este plano? Ele deixará de aparecer para novas compras.', [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'inativarPlanoConfirmado',
            'onCancelled' => 'Cancelled',
            'confirmButtonText' => 'Sim, inativar',
        ]);
    }

    #[On('inativarPlanoConfirmado')]
    public function inativarPlanoConfirmado(): void
    {
        if (! $this->id_global) {
            return;
        }

        if (ExclusaoPlano::inativar((int) $this->id_global)) {
            $this->alert('success', 'Plano inativado com sucesso');
        } else {
            $this->alert('error', 'Não foi possível inativar o plano.', [
                'position' => 'center',
                'toast' => false,
                'showConfirmButton' => true,
            ]);
        }

        $this->reset('id_global');
    }

    public function render()
    {
        $dados = Plano::when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nome', 'LIKE', '%' . $this->search . '%');
            });
        })
        ->orderBy('ordem')
        ->get();

        return view('livewire.planos-master.planos', ['dados' => $dados]);
    }
}

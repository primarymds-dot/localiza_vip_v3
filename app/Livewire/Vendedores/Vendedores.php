<?php

namespace App\Livewire\Vendedores;

use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Livewire\Traits\TransferenciaCreditoTrait;
use App\Models\User;
use App\Support\ControleAcesso;
use App\Support\RepassePlanos;
use App\Support\TransferenciaCredito;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Vendedores extends Component
{

    use WithFileUploads, LivewireAlert, WithPagination, RulesUserTrait, ConversaoTrait, TransferenciaCreditoTrait;

    public $active = 'Vendedores';
    public $model;
    public $id_global;
    public $search;
    public $user = [];

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('user', 'id_global', 'model', 'credito_email', 'credito_quantidade', 'credito_destino_pendente', 'credito_quantidade_pendente');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }


    public function store(){

        if (($this->user['status_vendedor'] ?? '') === 'Ativado') {
            ControleAcesso::aplicarVencimentoNaAtivacao($this->user);
            $this->user['status'] = 'Ativado';
        } else {
            $this->user['status'] = 'Desativado';
        }

        $this->rulesAdmStore();

        $usuario = User::create($this->user)->syncRoles('Vendedor');
        TransferenciaCredito::garantirLoginUsuario($usuario);
        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal()');

    }

    public function show($id)
    {
        $this->model = User::find($id);

        if ($this->model) {
            $this->user = $this->model->toArray();

            if ($this->model->data_vencimento) {
                $this->user['data_vencimento'] = date('Y-m-d\TH:i', strtotime($this->model->data_vencimento));
            }
        }
    }

    public function update()
    {
        if (($this->user['status_vendedor'] ?? '') === 'Ativado') {
            ControleAcesso::aplicarVencimentoNaAtivacao($this->user);
            $this->user['status'] = 'Ativado';
        } else {
            $this->user['status'] = 'Desativado';
        }

        $this->rulesAdmUpdate($this->model->id);

        $this->model->update($this->user);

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
        if ($this->id_global) {
             User::destroy($this->id_global);

            $this->alert('success', 'Deletado com Sucesso');
        }
    }

    public function render()
    {
        $dados = User::whereRelation('roles', 'name', 'Vendedor')
        ->where('id', '!=', auth()->user()->id)
        ->when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nome', 'LIKE', '%' . $this->search . '%');
            });
        })
        ->orderBy('nome')
        ->paginate(10)
        ->onEachSide(1);

        $resumosRepasse = RepassePlanos::resumosPorVendedores(
            $dados->getCollection()->pluck('id')->all()
        );

        return view('livewire.vendedores.vendedores', [
            'dados' => $dados,
            'resumosRepasse' => $resumosRepasse,
        ]);
    }
}

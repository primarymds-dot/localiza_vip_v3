<?php

namespace App\Livewire\ClienteApi;

use App\Http\Controllers\ModulosController;
use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Models\User;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class ClienteApi extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesUserTrait, ConversaoTrait;

    public $active = 'Cliente API';
    public $model;
    public $id_global;
    public $search;
    public $user = [];
    public $cliente_id_api;
    public $todosModulos = [];

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('user', 'id_global', 'model');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }

    public function mount(): void
    {
        $this->todosModulos = ModulosController::moduloApi();
    }

    public function store()
    {
        $this->rulesAdmStore();

        User::create($this->user)->syncRoles('API');
        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal()');
    }

    public function show($id)
    {
        $this->model = User::find($id);
        $this->cliente_id_api = $id;

        if ($this->model) {
            $this->user = $this->model->toArray();
            $this->user['modulos_api'] = $this->model->modulos_api ?? [];
            $this->user['valor_api'] = $this->model->valor_api !== null
                ? $this->exibirConverte($this->model->valor_api)
                : '';
            $this->user['vencimento_api'] = $this->model->vencimento_api
                ? $this->model->vencimento_api->format('Y-m-d\TH:i')
                : '';
            $this->user['status_api'] = $this->model->status_api ?? 'Inativo';
            $this->user['limite_api'] = $this->model->limite_api !== null
                ? (int) $this->model->limite_api
                : '';
        }
    }

    public function selecionarTodosPlano()
    {
        $this->user['modulos_api'] = $this->todosModulos;
    }

    public function limparPlanoModulos()
    {
        $this->user['modulos_api'] = [];
    }

    public function salvarPlanoApi()
    {
        $this->rulesPlanoApiUsuario();

        $modulos = array_values(array_unique($this->user['modulos_api'] ?? []));
        sort($modulos);

        $u = User::find($this->cliente_id_api);
        if (! $u) {
            $this->alert('error', 'Cliente não encontrado', ['position' => 'center']);

            return;
        }

        $u->update([
            'modulos_api' => $modulos,
            'valor_api' => $this->converte($this->user['valor_api']),
            'vencimento_api' => $this->user['vencimento_api'],
            'status_api' => $this->user['status_api'],
            'limite_api' => (int) $this->user['limite_api'],
        ]);

        $this->model = $u->fresh();
        $this->show($this->cliente_id_api);

        $this->alert('success', 'Plano de API salvo: um único valor e limite diário valem para todos os módulos selecionados.');
    }

    public function update()
    {
        $this->rulesAdmUpdate($this->model->id);
        $this->model->update($this->user);

        $this->alert('success', 'Atualizado com Sucesso');
        $this->js('minimizarModal()');
    }

    public function deleteConfirm($id): void
    {
        $this->id_global = $id;

        $this->confirm('Deseja Realmente Deletar ?', [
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
        $dados = User::whereRelation('roles', 'name', 'API')
            ->where('id', '!=', auth()->user()->id)
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query->where('nome', 'LIKE', '%' . $this->search . '%');
                });
            })
            ->orderBy('nome')
            ->paginate(10)
            ->onEachSide(1);

        return view('livewire.cliente_api.cliente_api', ['dados' => $dados]);
    }
}

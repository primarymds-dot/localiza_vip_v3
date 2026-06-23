<?php

namespace App\Livewire\Masters;

use App\Livewire\Traits\RulesUserTrait;
use App\Models\User;
use App\Support\EventoSeguranca;
use App\Support\TotpAutenticacao;
use App\Support\UltimoAcesso;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Masters extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesUserTrait;

    public $active = 'Master';
    public $model;
    public $id_global;
    public $search;
    public $user = [];
    public $twoFactorCodigo = '';
    public $twoFactorSecretTemp = '';
    public $twoFactorUri = '';
    public $contaMaster;

    public function mount()
    {
        $this->contaMaster = User::find(auth()->id());
    }

    public function iniciar2fa(): void
    {
        $this->twoFactorSecretTemp = TotpAutenticacao::gerarSecret();
        $this->twoFactorUri = TotpAutenticacao::uriProvisionamento(
            (string) $this->contaMaster->email,
            $this->twoFactorSecretTemp,
            (string) config('app.name', 'Localiza VIP')
        );
        $this->twoFactorCodigo = '';
    }

    public function confirmar2fa(): void
    {
        $this->validate([
            'twoFactorCodigo' => 'required|digits:6',
        ]);

        if (! $this->twoFactorSecretTemp || ! TotpAutenticacao::validar($this->twoFactorSecretTemp, $this->twoFactorCodigo)) {
            $this->alert('error', 'Código inválido. Verifique o aplicativo autenticador.');

            return;
        }

        $this->contaMaster->forceFill([
            'two_factor_secret' => $this->twoFactorSecretTemp,
            'two_factor_enabled' => true,
        ])->save();

        EventoSeguranca::registrar('2fa_ativado', $this->contaMaster->id, $this->contaMaster->email);

        $this->reset('twoFactorSecretTemp', 'twoFactorUri', 'twoFactorCodigo');
        $this->contaMaster = $this->contaMaster->fresh();

        $this->alert('success', 'Autenticação em duas etapas ativada com sucesso.');
    }

    public function desativar2fa(): void
    {
        $this->validate([
            'twoFactorCodigo' => 'required|digits:6',
        ]);

        if (! $this->contaMaster->two_factor_secret || ! TotpAutenticacao::validar((string) $this->contaMaster->two_factor_secret, $this->twoFactorCodigo)) {
            $this->alert('error', 'Código inválido.');

            return;
        }

        $this->contaMaster->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
        ])->save();

        EventoSeguranca::registrar('2fa_desativado', $this->contaMaster->id, $this->contaMaster->email);

        $this->reset('twoFactorCodigo');
        $this->contaMaster = $this->contaMaster->fresh();

        $this->alert('success', 'Autenticação em duas etapas desativada.');
    }

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('user', 'id_global', 'model');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }


    public function store(){
        
        $this->rulesMasterStore();

        $this->user['status'] = 'Ativado';

        if (empty($this->user['login'])) {
            $this->user['login'] = strstr((string) $this->user['email'], '@', true)
                ?: (string) $this->user['email'];
        }

        User::create($this->user)->syncRoles('Master');
        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal()');

    }

    public function show($id)
    {
        $this->model = User::find($id);

        if($this->model) {
            $this->user = $this->model->toArray();
        }
    }

    public function update()
    {
        if($this->model->id === 1){
            return;
        }

        $this->rulesMasterUpdate($this->model->id);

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
        $dados = User::whereRelation('roles', 'name', 'Master')
        ->where('id', '!=', 1)
        ->when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nome', 'LIKE', '%' . $this->search . '%');
            });
        })
        ->orderBy('nome')
        ->paginate(10)
        ->onEachSide(1);

        return view('livewire.masters.masters', [
            'dados' => $dados,
            'ultimosAcessos' => UltimoAcesso::listar(20),
            'eventosSeguranca' => EventoSeguranca::listarRecentes(25),
        ]);
    }
}

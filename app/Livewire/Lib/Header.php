<?php

namespace App\Livewire\Lib;

use App\Http\Controllers\Bancos\MpController;
use App\Http\Controllers\PixStaticoController;
use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Models\User;
use App\Support\EstoquePlano;
use App\Rules\MonetarioBrasileiro;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Intervention\Image\Facades\Image;
use Livewire\Attributes\On;

class Header extends Component
{

    use WithFileUploads, LivewireAlert, RulesUserTrait, ConversaoTrait;

    public $perfil = [];
    public $model;
    public $imgInput;
    public $config;
    public $cobrancasHeader = [];
    public $qtd;
    public $valor;
    public $role;
    public $saldo = 0;

    
    
    public function mount()
    {

        $this->model = User::find(auth()->user()->id);
        $this->perfil = $this->model->toArray();
        $this->config = Configuracao::current();
        $hoje = date('Y-m-d');
        $hora = date('H:i');
        $this->qtd = 0;

        $this->role = auth()->user()->roles->first()?->name ?? 'Master';
        $this->saldo = (float) ($this->model->saldo ?? 0);
    }

    #[On('saldo-atualizado')]
    public function atualizarSaldo(): void
    {
        $this->model = User::find(auth()->user()->id);
        $this->saldo = (float) ($this->model->saldo ?? 0);
    }

   
    public function submit()
    {

        $this->rulesPerfilUpdate(auth()->user()->id);

        if ($this->imgInput) {

            $nomeFile = uniqid() . '.' . $this->imgInput->getClientOriginalExtension();
            $this->imgInput->storeAs('user', $nomeFile);
            Image::make($this->imgInput)->resize(300, 300)->save('storage/user/' . $nomeFile);
            $this->perfil['img'] = $nomeFile;
        }

        $this->model->update($this->perfil);
        $this->mount();
        $this->js('minimizarModal()');
        $this->alert('success', 'Atualizado com Sucesso');
    }

    public function render()
    {
        $pedidos2 = Pedido::where('vendedor_id', auth()->user()->id)
            ->where('status', 'Aprovado')
            ->whereIn('utilizado', ['Não', 'Estoque'])
            ->get();

        $estoquePlanos = [];

        if ($this->role === 'Vendedor' && EstoquePlano::disponivel()) {
            $estoquePlanos = EstoquePlano::planosComEstoque((int) auth()->id());
        }

        return view('livewire.lib.header', [
            'pedidos2' => $pedidos2,
            'estoquePlanos' => $estoquePlanos,
            'usaEstoquePlanos' => EstoquePlano::disponivel(),
        ]);
    }
}

<?php

namespace App\Livewire\Pedidos;

use App\Models\Pedido;
use App\Support\AutorizacaoRecurso;
use App\Support\RepassePlanos;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class Pedidos extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination;

    public $active = 'Pedidos';
    public $vendedor_id;
    public $search;
    public $role;
    public $id_global;

    public function mount()
    {

        $this->role = auth()->user()->roles->first()?->name ?? 'Master';

        if ($this->role == 'Vendedor') {
            $this->vendedor_id = auth()->user()->id;
        }
    }

    public function deleteConfirm($id): void
    {
        $this->id_global = $id;

        $this->confirm("Deseja Realmente deletar ?", [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'confirmedDelete',
            'onCancelled' => 'Cancelled',
            'confirmButtonText' => 'Sim',
        ]);
    }

    #[On('confirmedDelete')]
    public function confirmedDelete()
    {
        $pedido = Pedido::findOrFail($this->id_global);

        try {
            AutorizacaoRecurso::exigirPedido($pedido);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->alert('error', 'Sem autorização para excluir este pedido.', ['position' => 'center']);

            return;
        }

        if ($pedido->utilizado == 'Sim') {
            $this->alert('error', 'Periodo já utilizado, impossivel exclusão', ['position' => 'center']);
            return;
        }

        if ($pedido->tipo_recebimento == 'Manual') {

            $pedido->delete();
            $this->alert('success', 'Deletado com sucesso!', ['position' => 'center']);
            return;
        }

        if (($pedido->tipo_recebimento == 'Mercado Pago' || $pedido->tipo_recebimento == 'Asaas') && $pedido->status == 'Aprovado') {

            
                $this->alert('error', 'Pedido já pago, impossivel exclusão', ['position' => 'center']);
                return;
            
        }

        $pedido->delete();
        $this->alert('success', 'Deletado com sucesso!', ['position' => 'center']);
        return;
    }


    public function marcaPago($id): void
    {
        if ($this->role != 'Master') {
            $this->alert('error', 'Operação não permitida!');
            return;
        }

        $this->id_global = $id;

        $this->confirm("Deseja Realmente Marca como pago ?, esse processo é irreversivel", [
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

            $pedido = Pedido::find($this->id_global);

            if ($pedido && $pedido->status !== 'Aprovado') {
                RepassePlanos::processarPagamentoPedido($pedido, auth()->user());

                $pedido->status = 'Aprovado';
                $pedido->data_pagamento = date('Y-m-d H:i');
                $pedido->save();
            }

            $this->alert('success', 'Alterado com Sucesso');
        }
    }

    public function render()
    {
        $dados = Pedido::with(['cliente', 'vendedor'])
            ->when($this->search, function ($q) {
                $q->where('identificador_pagamento', $this->search);
            })
            ->when($this->vendedor_id, function ($query) {
                $query->where(function ($query) {
                    $query->where('vendedor_id', $this->vendedor_id);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->onEachSide(1);

        return view('livewire.pedidos.pedidos', ['dados' => $dados]);
    }
}

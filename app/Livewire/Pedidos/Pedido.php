<?php

namespace App\Livewire\Pedidos;

use App\Http\Controllers\Bancos\AsaasController;
use App\Models\Pedido as pedidoModel;
use App\Support\AutorizacaoRecurso;
use Illuminate\Auth\Access\AuthorizationException;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

class Pedido extends Component
{
    use LivewireAlert, WithPagination;

    public $active = 'Pedidos';
    public $pedido_id;
    public $role;

    public function mount($id)
    {
        $this->pedido_id = $id;
        $this->role = auth()->user()->roles->first()?->name ?? 'Master';

        AutorizacaoRecurso::exigirPedido(pedidoModel::find($this->pedido_id));
    }

    public function render()
    {
        $pedido = pedidoModel::find($this->pedido_id);

        AutorizacaoRecurso::exigirPedido($pedido);

        if ($pedido->tipo_recebimento == 'Asaas' && $pedido->status == 'Aguardando' && $pedido->vencimento < date('Y-m-d H:i')) {
            $cancelar = (new AsaasController)->cancelarCobranca($pedido);
            if ($cancelar['status'] == 200) {
                $pedido->status = 'Cancelado';
                $pedido->save();
            }
        }

        return view('livewire.pedidos.pedido', ['pedido' => $pedido]);
    }

    public function copiar()
    {
        $this->js('copiarJs()');
        $this->alert('success', 'Copiado com Sucesso', ['position' => 'center']);
    }
}

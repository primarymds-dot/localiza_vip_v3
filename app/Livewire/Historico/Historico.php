<?php

namespace App\Livewire\Historico;

use App\Models\Historico_consulta;
use App\Models\Historico_estoque_plano;
use App\Models\Historico_transferencia;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\WithPagination;

class Historico extends Component
{

    use  LivewireAlert, WithPagination;

    public $active = 'Históricos';
    public $role;
    public $id_vendedor;
    public $id_consultante;
    public $id_destino;
    public $id_usuario_transferencia;
    public $de;
    public $ate;
    public $filtro_transferencias = '';

    public function mount()
    {
        $this->role = auth()->user()->roles->first()?->name ?? 'Master';

        if ($this->role == 'Vendedor') {
            $this->id_vendedor = auth()->user()->id;
            $this->id_usuario_transferencia = auth()->user()->id;
        } elseif ($this->role == 'Cliente') {
            $this->id_consultante = auth()->user()->id;
            $this->id_destino = auth()->user()->id;
        }
    }

    public function filtrarTransferencias(string $periodo): void
    {
        $this->filtro_transferencias = $periodo;
        $this->resetPage('transferenciasPage');
    }

    public function render()
    {
        $dados = Historico_consulta::with(['consultante', 'vendedor'])
            ->when($this->id_consultante, function ($query) {
                $query->where(function ($query) {
                    $query->where('consultante_id', $this->id_consultante);
                });
            })
            ->when($this->id_vendedor, function ($query) {
                $query->where(function ($query) {
                    $query->where('vendedor_id', $this->id_vendedor);
                });
            })
            ->when($this->de, function ($query) {
                $query->where(function ($query) {
                    $query->where('data', '>=', $this->de);
                });
            })
            ->when($this->ate, function ($query) {
                $query->where(function ($query) {
                    $query->where('data', '<=', $this->ate);
                });
            })
            ->orderBy('data', 'DESC')
            ->paginate(10)
            ->onEachSide(1);

        $transferencias = Historico_transferencia::with(['origem', 'destino'])
            ->when($this->id_destino, function ($query) {
                $query->where('destino_id', $this->id_destino);
            })
            ->when($this->id_usuario_transferencia, function ($query) {
                $query->where(function ($query) {
                    $query->where('origem_id', $this->id_usuario_transferencia)
                        ->orWhere('destino_id', $this->id_usuario_transferencia);
                });
            })
            ->when($this->filtro_transferencias === 'hoje', function ($query) {
                $query->whereDate('data', now()->toDateString());
            })
            ->when($this->filtro_transferencias === '7', function ($query) {
                $query->where('data', '>=', now()->subDays(7)->startOfDay());
            })
            ->when($this->filtro_transferencias === '30', function ($query) {
                $query->where('data', '>=', now()->subDays(30)->startOfDay());
            })
            ->when($this->de, function ($query) {
                $query->where('data', '>=', $this->de);
            })
            ->when($this->ate, function ($query) {
                $query->where('data', '<=', $this->ate . ' 23:59:59');
            })
            ->orderBy('data', 'DESC')
            ->paginate(10, ['*'], 'transferenciasPage')
            ->onEachSide(1);

        $movimentosEstoque = new LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'estoquePage']);

        if (Schema::hasTable('historico_estoque_planos')) {
            $movimentosEstoque = Historico_estoque_plano::with(['plano', 'cliente', 'vendedor'])
                ->when($this->id_vendedor, fn ($query) => $query->where('vendedor_id', $this->id_vendedor))
                ->when($this->de, fn ($query) => $query->where('data', '>=', $this->de))
                ->when($this->ate, fn ($query) => $query->where('data', '<=', $this->ate . ' 23:59:59'))
                ->orderBy('data', 'DESC')
                ->paginate(10, ['*'], 'estoquePage')
                ->onEachSide(1);
        }

        return view('livewire.historico.historico', [
            'dados' => $dados,
            'transferencias' => $transferencias,
            'movimentosEstoque' => $movimentosEstoque,
        ]);
    }
}

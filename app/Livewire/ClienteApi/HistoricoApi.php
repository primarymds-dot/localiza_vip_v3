<?php

namespace App\Livewire\ClienteApi;

use App\Http\Controllers\ModulosController;
use App\Models\Historico_consulta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\WithPagination;

class HistoricoApi extends Component
{

    use  LivewireAlert, WithPagination;

    public $active = 'Históricos Api';
    public $id_vendedor;

    public $id_consultante;
    public $de;
    public $ate;
    public $modulo;

    public function render()
    {
        $dados = Historico_consulta::with(['consultante'])
        ->when($this->de, function ($query) {
            $query->where('data', '>=', $this->de);
        })
        ->when($this->ate, function ($query) {
            $query->where('data', '<=', $this->ate);
        })
        ->when($this->id_consultante, function ($query) {
            $query->where('consultante_id',  $this->id_consultante);
        })
        ->when($this->modulo, function ($query) {
            $query->where('modulo',  $this->modulo);
        })

        ->where('painel_ou_api', 'API')
        ->select(DB::raw('DATE(data) as data'), 'consultante_id', 'modulo', DB::raw('COUNT(*) as total_consultas'))
        ->groupBy(DB::raw('DATE(data)'), 'consultante_id', 'modulo')
        ->orderBy('data', 'DESC')
        ->paginate(10)
        ->onEachSide(1);

        $consultantes = User::whereRelation('roles', 'name', 'API')->orderBy('nome')->get();
        $modulos = ModulosController::moduloApi();

        return view('livewire.cliente_api.historico_api',['dados' => $dados, 'consultantes' => $consultantes, 'modulos' => $modulos]);
    }
}

<?php

namespace App\Livewire\Home;

use App\Models\Modulo;
use App\Models\NotificacaoGlobal;
use App\Support\AcessoModuloPlano;
use App\Support\ModuloCardHome;
use App\Support\ModulosVeiculares;
use App\Support\NotificacaoGlobalDepuracao;
use App\Support\SaudacaoPainel;
use Carbon\Carbon;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class Home extends Component
{
    use LivewireAlert;
    public $active = 'Home';
    public $search;
    public $role;
    public $vencimento = false;

    public function mount(){


        $this->role = auth()->user()->roles->first()?->name ?? 'Master';

        if ($this->role == 'Cliente' && auth()->user()->data_vencimento) {
            $vencimento = Carbon::parse(auth()->user()->data_vencimento)->subDays(3)->format('Y-m-d H:i');

            if ($vencimento < date('Y-m-d H:i')) {
                $this->vencimento = true;
            }
        }
    }

    public function avisoManutencao(): void
    {
        $this->alert('info', ModulosVeiculares::mensagemManutencao(), ['position' => 'center']);
    }

    public function avisoSemAcessoPlano(): void
    {
        $this->alert('info', AcessoModuloPlano::MENSAGEM_SEM_ACESSO, ['position' => 'center']);
    }

    public function avisoLimiteAtingido(): void
    {
        $this->alert(
            'info',
            'Você atingiu o limite de consultas deste módulo. Os demais módulos continuam disponíveis.',
            ['position' => 'center']
        );
    }

    public function render()
    {
        $dados = Modulo::when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nome', 'LIKE', '%' . $this->search . '%')
                    ->orWhere('titulo', 'LIKE', '%' . $this->search . '%')
                    ->orWhere('descricao', 'LIKE', '%' . $this->search . '%');
            });
        })
        ->where('status', '!=', 'Desativado')
        ->orderBy('ordem')
        ->orderBy('nome')
        ->get()
        ->each(function (Modulo $modulo) {
            $modulo->card_resumo = ModuloCardHome::dados(
                $modulo,
                auth()->user(),
                $this->role
            );
        });

        $usuario = auth()->user();
        $diagnostico = NotificacaoGlobal::diagnosticoVisibilidade($usuario);
        $notificacaoGlobal = $diagnostico['notificacao'];

        NotificacaoGlobalDepuracao::registrarFluxoHome($usuario, $diagnostico, $notificacaoGlobal);

        return view('livewire.home.home', [
            'dados' => $dados,
            'notificacaoGlobal' => $notificacaoGlobal,
            'saudacao' => SaudacaoPainel::dados($usuario, $this->role),
        ]);
    }
}

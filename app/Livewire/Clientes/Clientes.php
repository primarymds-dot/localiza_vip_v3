<?php

namespace App\Livewire\Clientes;

use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Livewire\Traits\TransferenciaCreditoTrait;
use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use App\Support\AutorizacaoRecurso;
use App\Support\ControleAcesso;
use App\Support\EstoquePlano;
use App\Support\TransferenciaCredito;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Clientes extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesUserTrait, ConversaoTrait, TransferenciaCreditoTrait;

    public $active = 'Clientes';
    public $vendedor_id;
    public $model;
    public $id_global;
    public $search;
    public $user = [];
    public $role;
    public $vendedor;
    public $periodo_id;
    public $plano_id;
    public $periodo;
    public $plano_selecionado;
    public $periodos_diponiveis;
    public $planos_estoque;
    public $dadosClienteCadastro = [];

    public function mount()
    {
        $this->role = auth()->user()->roles->first()?->name ?? 'Master';
        $this->vendedor = User::find(auth()->user()->id);

        if ($this->role == 'Vendedor') {
            $this->vendedor_id = $this->vendedor->id;
            $this->carregarPlanosDisponiveis();
        }
    }

    private function carregarPlanosDisponiveis(): void
    {
        if (EstoquePlano::disponivel()) {
            $this->planos_estoque = EstoquePlano::planosComEstoque((int) $this->vendedor_id);

            return;
        }

        $this->periodos_diponiveis = Pedido::query()
            ->where('vendedor_id', $this->vendedor_id)
            ->where('status', 'Aprovado')
            ->whereIn('utilizado', ['Não', 'Estoque'])
            ->get();
    }

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('user', 'id_global', 'model', 'credito_email', 'credito_quantidade', 'credito_destino_pendente', 'credito_quantidade_pendente');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }

    public function store()
    {
        if ($this->role == 'Vendedor') {
            $this->user['vendedor_id'] = $this->vendedor->id;
        }

        $this->rulesColaboradortore();

        if ($this->role === 'Master') {
            ControleAcesso::aplicarVencimentoNaAtivacao($this->user);
            $this->user['status'] = 'Ativado';
        }

        $senhaPlana = (string) ($this->user['password'] ?? '');

        $usuario = User::create($this->user)->syncRoles('Cliente');
        TransferenciaCredito::garantirLoginUsuario($usuario);
        $usuario->refresh();

        $this->dadosClienteCadastro = [
            'nome' => $usuario->nome,
            'usuario' => $usuario->login ?: strstr((string) $usuario->email, '@', true),
            'senha' => $senhaPlana !== '' ? $senhaPlana : '—',
            'link' => route('login'),
            'criado_em' => $usuario->created_at
                ? Carbon::parse($usuario->created_at)->format('d/m/Y')
                : now()->format('d/m/Y'),
            'expira_em' => $usuario->data_vencimento
                ? Carbon::parse($usuario->data_vencimento)->format('d/m/Y')
                : '—',
            'plano' => $this->resolverPlanoCliente($usuario),
        ];

        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal(); setTimeout(() => { $("#dadosCadastroModal").modal("show"); }, 450);');
    }

    private function resolverPlanoCliente(User $usuario): string
    {
        if (! $usuario->data_vencimento) {
            return 'Aguardando ativação';
        }

        $criado = $usuario->created_at ?? now();
        $dias = (int) Carbon::parse($criado)->diffInDays(Carbon::parse($usuario->data_vencimento));

        if ($dias <= 0) {
            $dias = ControleAcesso::DIAS_PLANO_PADRAO;
        }

        $plano = Plano::where('periodo', $dias)->orderBy('ordem')->first();

        return $plano?->nome ?? ($dias . ' dias');
    }

    public function show($id)
    {
        try {
            $this->model = AutorizacaoRecurso::exigirCliente(User::find($id));
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $this->user = $this->model->toArray();
    }

    public function update()
    {
        try {
            AutorizacaoRecurso::exigirCliente($this->model);
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        if ($this->role == 'Master') {
            $this->rulesColaboradorUpdatePeloMaster($this->model->id);
        } else {
            $this->rulesColaboradorUpdate($this->model->id);
        }

        if ($this->role === 'Master' && ! empty($this->user['data_vencimento'])) {
            $this->user['status'] = 'Ativado';
        }

        $this->model->update($this->user);

        $this->alert('success', 'Atualizado com Sucesso');
        $this->js('minimizarModal()');
    }

    public function addPeriodo()
    {
        if (EstoquePlano::disponivel() && AutorizacaoRecurso::ehVendedor()) {
            $this->aplicarPlanoDoEstoque();

            return;
        }

        $this->aplicarPeriodoDoPedido();
    }

    private function aplicarPlanoDoEstoque(): void
    {
        try {
            $cliente = $this->resolverClienteAtual();
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $this->validate([
            'plano_id' => 'required|integer',
        ]);

        $plano = Plano::find($this->plano_id);

        if (! $plano) {
            $this->alert('error', 'Plano não encontrado.', ['position' => 'center']);

            return;
        }

        try {
            AutorizacaoRecurso::exigirAplicacaoPlanoEstoque($cliente, (int) $plano->id);
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $dias = $plano->periodo > 1 ? 'dias' : 'dia';

        $this->plano_selecionado = $plano;
        $this->model = $cliente;

        $this->confirm(
            'Deseja aplicar o plano ' . $plano->nome
            . ' (' . $plano->periodo . ' ' . $dias . ') para o cliente '
            . $cliente->nome . '?',
            [
                'toast' => false,
                'position' => 'center',
                'showConfirmButton' => true,
                'cancelButtonText' => 'Cancelar',
                'onConfirmed' => 'confirmedAddSaldo',
                'onCancelled' => 'Cancelled',
                'confirmButtonText' => 'Sim',
            ]
        );
    }

    private function aplicarPeriodoDoPedido(): void
    {
        try {
            $cliente = $this->resolverClienteAtual();
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $this->validate([
            'periodo_id' => 'required|integer',
        ]);

        $pedido = Pedido::find($this->periodo_id);

        try {
            $this->periodo = AutorizacaoRecurso::exigirPedido($pedido);
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        if (! in_array($this->periodo->utilizado, ['Não', 'Estoque'], true)) {
            $this->alert('error', 'Este período já foi utilizado.', ['position' => 'center']);

            return;
        }

        $this->model = $cliente;
        $dias = $this->periodo->periodo > 1 ? 'dias' : 'dia';

        $this->confirm(
            'Deseja Realmente Adicionar Período de ' . $this->periodo->periodo . ' ' . $dias
            . ' para o cliente ' . $cliente->nome . '?',
            [
                'toast' => false,
                'position' => 'center',
                'showConfirmButton' => true,
                'cancelButtonText' => 'Cancelar',
                'onConfirmed' => 'confirmedAddSaldo',
                'onCancelled' => 'Cancelled',
                'confirmButtonText' => 'Sim',
            ]
        );
    }

    #[On('confirmedAddSaldo')]
    public function confirmedAddSaldo()
    {
        if (EstoquePlano::disponivel() && AutorizacaoRecurso::ehVendedor() && $this->plano_id) {
            $this->confirmarPlanoDoEstoque();

            return;
        }

        $this->confirmarPeriodoDoPedido();
    }

    private function confirmarPlanoDoEstoque(): void
    {
        try {
            $cliente = $this->resolverClienteAtual();
            $plano = Plano::findOrFail($this->plano_id);
            EstoquePlano::venderParaCliente(auth()->user(), $plano, $cliente);
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        } catch (\InvalidArgumentException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $this->carregarPlanosDisponiveis();
        $this->reset('plano_id', 'plano_selecionado');
        $this->js('minimizarModal()');
        $this->alert('success', 'Plano aplicado com sucesso', ['position' => 'center']);
    }

    private function confirmarPeriodoDoPedido(): void
    {
        try {
            $cliente = $this->resolverClienteAtual();
            $pedido = AutorizacaoRecurso::exigirPedido($this->periodo);
        } catch (AuthorizationException $exception) {
            $this->alert('error', $exception->getMessage(), ['position' => 'center']);

            return;
        }

        $pedido->cliente_utilizado_id = $cliente->id;
        $pedido->utilizado = 'Sim';
        $pedido->data_ativacao = date('Y-m-d H:i');
        $pedido->save();

        ControleAcesso::renovarVencimento($cliente, (int) $pedido->periodo);

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'plano_id')) {
            $planoId = $pedido->plano_id ?: \App\Models\Plano::query()
                ->where('valor', $pedido->valor)
                ->orderByDesc('periodo')
                ->value('id');

            if ($planoId) {
                $cliente->plano_id = $planoId;
                $cliente->save();
            }
        }

        $this->js('minimizarModal()');
        $this->alert('success', 'Período adicionado com sucesso', ['position' => 'center']);
    }

    /**
     * @throws AuthorizationException
     */
    private function resolverClienteAtual(): User
    {
        if (! $this->model?->id) {
            throw new AuthorizationException('Cliente não selecionado.');
        }

        return AutorizacaoRecurso::exigirCliente(User::find($this->model->id));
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
            $cliente = User::find($this->id_global);

            try {
                AutorizacaoRecurso::exigirCliente($cliente);
            } catch (AuthorizationException) {
                $this->alert('error', 'Sem autorização para excluir este cliente.');

                return;
            }

            User::destroy($this->id_global);

            $this->alert('success', 'Deletado com Sucesso');
        }
    }

    public function render()
    {
        $dados = User::whereRelation('roles', 'name', 'Cliente')
            ->where('id', '!=', auth()->user()->id)
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query->where('nome', 'LIKE', '%' . $this->search . '%');
                });
            })
            ->when($this->vendedor_id, function ($query) {
                $query->where(function ($query) {
                    $query->where('vendedor_id', $this->vendedor_id);
                });
            })
            ->orderBy('nome')
            ->paginate(10)
            ->onEachSide(1);

        $vendedores = User::whereRelation('roles', 'name', 'Vendedor')->get();

        if ($this->role === 'Vendedor') {
            $this->carregarPlanosDisponiveis();
        }

        return view('livewire.clientes.clientes', [
            'dados' => $dados,
            'vendedores' => $vendedores,
            'usaEstoquePlanos' => EstoquePlano::disponivel(),
        ]);
    }
}

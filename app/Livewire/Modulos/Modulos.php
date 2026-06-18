<?php

namespace App\Livewire\Modulos;

use App\Http\Controllers\ModulosController;
use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesModulosTrait;
use App\Livewire\Traits\RulesUserTrait;
use App\Models\Modulo;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Intervention\Image\Facades\Image;

class Modulos extends Component
{
    use WithFileUploads, LivewireAlert, WithPagination, RulesModulosTrait, ConversaoTrait;

    public $active = 'Módulos';
    public $model;
    public $id_global;
    public $search;
    public $modulo = [];
    public $imgInput4;
    public $planoIds = [];

    #[On('limpar')]
    public function limpar()
    {
        $this->reset('modulo', 'id_global', 'model', 'planoIds');
    }

    public function hydrate(): void
    {
        $this->resetValidation();
    }


    public function store(){
        
        $this->rules();
       
        if ($this->imgInput4) {

            $nomeFile = uniqid() . '.' . $this->imgInput4->getClientOriginalExtension();
            $this->imgInput4->storeAs('user', $nomeFile);
            Image::make($this->imgInput4)->resize(300, 300)->save('storage/user/' . $nomeFile);
            $this->modulo['img'] = $nomeFile;
        }

        $this->normalizarConfigModulo();

        $modulo = Modulo::create($this->modulo);
        $this->sincronizarPlanos($modulo);

        $this->alert('success', 'Cadastrado com Sucesso');
        $this->js('minimizarModal()');

    }

    public function show($id): void
    {
        $this->id_global = (int) $id;
        $this->model = Modulo::find($id);

        if (! $this->model) {
            $this->alert('error', 'Módulo não encontrado.', ['position' => 'center']);

            return;
        }

        $this->modulo = $this->model->toArray();
        $this->modulo['id'] = $this->model->id;
        $this->modulo['qtd_diaria'] = (int) ($this->model->qtd_diaria ?? 0);
        $this->modulo['qtd_mensal'] = (int) ($this->model->qtd_mensal ?? 0);
        $this->modulo['tipo_cobranca'] = $this->model->tipo_cobranca ?? 'plano';
        $this->modulo['valor'] = (float) ($this->model->valor ?? 0);
        $this->modulo['status'] = $this->normalizarStatusModulo($this->model->status);
        $this->modulo['titulo'] = $this->model->titulo;
        $this->modulo['descricao'] = $this->model->descricao;
        $this->modulo['ordem'] = (int) ($this->model->ordem ?? 0);
        $this->planoIds = $this->carregarPlanoIdsModulo($this->model);
    }

    /**
     * @return list<string>
     */
    private function carregarPlanoIdsModulo(Modulo $modulo): array
    {
        if (! Schema::hasTable('modulo_plano')) {
            return [];
        }

        return $modulo->planos()
            ->pluck('planos.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function update(): void
    {
        $modulo = $this->resolverModuloEmEdicao();

        if (! $modulo) {
            $this->alert(
                'error',
                'Não foi possível identificar o módulo. Feche o formulário e abra novamente.',
                ['position' => 'center']
            );

            return;
        }

        $this->rulesUpdate();

        if ($this->imgInput4) {
            $nomeFile = uniqid() . '.' . $this->imgInput4->getClientOriginalExtension();
            $this->imgInput4->storeAs('user', $nomeFile);
            Image::make($this->imgInput4)->resize(300, 300)->save('storage/user/' . $nomeFile);
            $this->modulo['img'] = $nomeFile;
        }

        $this->normalizarConfigModulo();

        $modulo->update($this->dadosAtualizacaoModulo($modulo));
        $this->sincronizarPlanos($modulo);

        $this->model = $modulo->fresh();
        $this->modulo['status'] = $this->model->status;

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
            Modulo::destroy($this->id_global);

            $this->alert('success', 'Deletado com Sucesso');
        }
    }

    private function normalizarConfigModulo(): void
    {
        $this->modulo['qtd_diaria'] = max(0, (int) ($this->modulo['qtd_diaria'] ?? 0));
        $this->modulo['qtd_mensal'] = max(0, (int) ($this->modulo['qtd_mensal'] ?? 0));
        $this->modulo['status'] = $this->normalizarStatusModulo($this->modulo['status'] ?? null);

        $tipo = strtolower(trim((string) ($this->modulo['tipo_cobranca'] ?? 'plano')));

        if (! in_array($tipo, ['plano', 'prepago'], true)) {
            $tipo = 'plano';
        }

        $this->modulo['tipo_cobranca'] = $tipo;
        $this->modulo['valor'] = max(0, (float) str_replace(',', '.', (string) ($this->modulo['valor'] ?? 0)));
        $this->modulo['ordem'] = max(0, (int) ($this->modulo['ordem'] ?? 0));
    }

    private function resolverModuloEmEdicao(): ?Modulo
    {
        if ($this->model instanceof Modulo && $this->model->exists) {
            return $this->model;
        }

        $id = (int) ($this->modulo['id'] ?? $this->id_global ?? 0);

        if ($id < 1) {
            return null;
        }

        return Modulo::find($id);
    }

    private function normalizarStatusModulo(?string $status, ?string $fallback = null): string
    {
        $permitidos = ['Ativado', 'Desativado', 'Manutenção'];
        $status = trim((string) $status);

        if (in_array($status, $permitidos, true)) {
            return $status;
        }

        $fallback = trim((string) $fallback);

        if (in_array($fallback, $permitidos, true)) {
            return $fallback;
        }

        return 'Ativado';
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosAtualizacaoModulo(Modulo $modulo): array
    {
        $dados = [
            'status' => $this->normalizarStatusModulo($this->modulo['status'] ?? null, $modulo->status),
            'qtd_diaria' => $this->modulo['qtd_diaria'] ?? 0,
        ];

        if (Schema::hasColumn('modulos', 'titulo')) {
            $dados['titulo'] = $this->modulo['titulo'] ?? null;
        }

        if (Schema::hasColumn('modulos', 'descricao')) {
            $dados['descricao'] = $this->modulo['descricao'] ?? null;
        }

        if (Schema::hasColumn('modulos', 'ordem')) {
            $dados['ordem'] = $this->modulo['ordem'] ?? 0;
        }

        if (Schema::hasColumn('modulos', 'qtd_mensal')) {
            $dados['qtd_mensal'] = $this->modulo['qtd_mensal'] ?? 0;
        }

        if (Schema::hasColumn('modulos', 'tipo_cobranca')) {
            $dados['tipo_cobranca'] = $this->modulo['tipo_cobranca'] ?? 'plano';
        }

        if (($this->modulo['tipo_cobranca'] ?? 'plano') === 'prepago') {
            $dados['valor'] = $this->modulo['valor'] ?? 0;
        }

        if (! empty($this->modulo['img'])) {
            $dados['img'] = $this->modulo['img'];
        }

        return $dados;
    }

    private function sincronizarPlanos(Modulo $modulo): void
    {
        if (! Schema::hasTable('modulo_plano')) {
            return;
        }

        $ids = collect($this->planoIds ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $modulo->planos()->sync($ids);
    }

    public function render()
    {
        $dados = Modulo::when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nome', 'LIKE', '%' . $this->search . '%');
            });
        })
        ->orderBy('ordem')
        ->orderBy('nome')
        ->get();

        $array = ModulosController::moduloConsulta();
        $planosDisponiveis = Plano::query()->orderBy('ordem')->orderBy('nome')->get();

        return view('livewire.modulos.modulos', [
            'dados' => $dados,
            'array' => $array,
            'planosDisponiveis' => $planosDisponiveis,
        ]);
    }
}

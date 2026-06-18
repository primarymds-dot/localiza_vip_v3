<?php

namespace App\Livewire\Configuracao;

use App\Models\BackupRegistro;
use App\Support\BackupService;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupSistema extends Component
{
    use LivewireAlert, WithPagination;

    public ?int $restoreId = null;

    public ?int $deleteId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('Master'), 403);
    }

    public function gerarBackup(): void
    {
        try {
            $result = BackupService::run(
                automatico: false,
                userId: Auth::id(),
            );

            $this->alert('success', 'Backup gerado: '.$result['registro']->arquivo);
            $this->resetPage();
        } catch (\Throwable $e) {
            $this->alert('error', 'Erro ao gerar backup: '.$e->getMessage());
        }
    }

    public function download(int $id): ?StreamedResponse
    {
        $registro = BackupRegistro::findOrFail($id);

        if ($registro->status !== 'concluido') {
            $this->alert('error', 'Este backup nao esta disponivel para download.');

            return null;
        }

        $path = BackupService::pathFor($registro->arquivo);

        if (! file_exists($path)) {
            $this->alert('error', 'Arquivo de backup nao encontrado no disco.');

            return null;
        }

        return response()->streamDownload(function () use ($path) {
            echo file_get_contents($path);
        }, $registro->arquivo, [
            'Content-Type' => 'application/sql',
        ]);
    }

    public function restoreConfirm(int $id): void
    {
        $registro = BackupRegistro::findOrFail($id);

        if ($registro->status !== 'concluido') {
            $this->alert('error', 'Somente backups concluidos podem ser restaurados.');

            return;
        }

        $this->restoreId = $id;

        $this->confirm("Restaurar o backup \"{$registro->arquivo}\"? Os dados atuais serao substituidos.", [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'confirmedRestore',
            'onCancelled' => 'cancelledRestore',
            'confirmButtonText' => 'Restaurar',
        ]);
    }

    #[On('confirmedRestore')]
    public function confirmedRestore(): void
    {
        if (! $this->restoreId) {
            return;
        }

        $registro = BackupRegistro::find($this->restoreId);

        if (! $registro) {
            return;
        }

        try {
            BackupService::restore($registro->arquivo);
            $this->alert('success', 'Backup restaurado com sucesso.');
        } catch (\Throwable $e) {
            $this->alert('error', 'Erro ao restaurar: '.$e->getMessage());
        } finally {
            $this->restoreId = null;
        }
    }

    #[On('cancelledRestore')]
    public function cancelledRestore(): void
    {
        $this->restoreId = null;
    }

    public function deleteConfirm(int $id): void
    {
        $this->deleteId = $id;

        $this->confirm('Deseja excluir este backup?', [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'confirmedDelete',
            'onCancelled' => 'cancelledDelete',
            'confirmButtonText' => 'Excluir',
        ]);
    }

    #[On('confirmedDelete')]
    public function confirmedDelete(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $registro = BackupRegistro::find($this->deleteId);

        if ($registro) {
            try {
                BackupService::delete($registro->arquivo);
                $this->alert('success', 'Backup excluido.');
            } catch (\Throwable $e) {
                $this->alert('error', 'Erro ao excluir: '.$e->getMessage());
            }
        }

        $this->deleteId = null;
    }

    #[On('cancelledDelete')]
    public function cancelledDelete(): void
    {
        $this->deleteId = null;
    }

    public function render()
    {
        $backups = BackupRegistro::with('usuario')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->onEachSide(1);

        return view('livewire.configuracao.backup-sistema', [
            'backups' => $backups,
            'diretorio' => BackupService::directory(),
        ]);
    }
}

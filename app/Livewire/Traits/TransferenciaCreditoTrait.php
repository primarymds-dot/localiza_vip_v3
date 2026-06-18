<?php

namespace App\Livewire\Traits;

use App\Models\User;
use App\Support\TransferenciaCredito;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Livewire\Attributes\On;

trait TransferenciaCreditoTrait
{
    public $credito_email = '';
    public $credito_quantidade = '';
    public $credito_destino_pendente = '';
    public $credito_quantidade_pendente = '';

    public function enviarCreditos(): void
    {
        $this->credito_quantidade = $this->normalizarQuantidadeCredito($this->credito_quantidade);

        $this->validate([
            'credito_email' => 'required|string|min:3|max:250',
            'credito_quantidade' => 'required|numeric|min:0.01',
        ], [
            'credito_email.required' => 'Informe o e-mail ou @usuário do destinatário.',
            'credito_quantidade.min' => 'A quantidade deve ser maior que zero.',
        ]);

        $destino = TransferenciaCredito::resolverDestino($this->credito_email);

        if (! $destino) {
            $this->addError('credito_email', 'Destinatário não encontrado. Informe o e-mail ou @usuário correto.');
            return;
        }

        $valor = (float) $this->credito_quantidade;

        $this->credito_destino_pendente = $this->credito_email;
        $this->credito_quantidade_pendente = (string) $valor;

        $arroba = $destino->arroba;

        $this->confirm(
            'Deseja enviar ' . $this->exibirConverte($valor) . ' créditos para ' . $destino->nome . ' (' . $arroba . ')?',
            [
                'toast' => false,
                'position' => 'center',
                'showConfirmButton' => true,
                'cancelButtonText' => 'Cancelar',
                'onConfirmed' => 'confirmedEnviarCreditos',
                'confirmButtonText' => 'Sim',
            ]
        );
    }

    #[On('confirmedEnviarCreditos')]
    public function confirmedEnviarCreditos(): void
    {
        try {
            $origem = User::find(auth()->id());
            $role = $origem->roles->first()?->name ?? 'Master';
            $valor = (float) $this->credito_quantidade_pendente;

            if ($valor <= 0) {
                $this->alert('error', 'Quantidade de créditos inválida.', ['position' => 'center']);
                return;
            }

            TransferenciaCredito::executar(
                $origem,
                $this->credito_destino_pendente,
                $valor,
                $role
            );

            $destino = TransferenciaCredito::resolverDestino($this->credito_destino_pendente);

            $this->reset(
                'credito_email',
                'credito_quantidade',
                'credito_destino_pendente',
                'credito_quantidade_pendente'
            );
            $this->dispatch('saldo-atualizado');
            $this->js('minimizarModal()');

            $arroba = $destino?->arroba ?? '';
            $this->alert(
                'success',
                'Créditos enviados com sucesso para ' . ($destino?->nome ?? 'destinatário') . ($arroba ? ' (' . $arroba . ')' : ''),
                ['position' => 'center']
            );
        } catch (InvalidArgumentException $e) {
            $this->alert('error', $e->getMessage(), ['position' => 'center']);
        } catch (QueryException $e) {
            $this->alert(
                'error',
                'Não foi possível registrar a transferência. Execute: php artisan migrate',
                ['position' => 'center']
            );
        }
    }

    protected function normalizarQuantidadeCredito(string $valor): string
    {
        $valor = trim(str_replace(['R$', ' '], '', $valor));

        if ($valor === '') {
            return $valor;
        }

        if (str_contains($valor, ',')) {
            return $this->converte($valor);
        }

        if (preg_match('/^\d+(\.\d+)?$/', $valor)) {
            return $valor;
        }

        return $this->converte($valor);
    }
}

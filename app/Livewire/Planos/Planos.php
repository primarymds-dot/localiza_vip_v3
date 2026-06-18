<?php

namespace App\Livewire\Planos;

use App\Http\Controllers\Bancos\AsaasController;
use App\Http\Controllers\Bancos\MpController;
use App\Http\Controllers\PixStaticoController;
use App\Models\Plano;
use Livewire\Component;
use App\Livewire\Traits\ConversaoTrait;
use App\Livewire\Traits\RulesModulosTrait;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Support\EstoquePlano;
use Carbon\Carbon;
use Livewire\WithFileUploads;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\WithPagination;


class Planos extends Component
{

    use WithFileUploads, LivewireAlert, WithPagination, RulesModulosTrait, ConversaoTrait;

    public $active = 'Planos';
    public $id_global;
    public $config;

    public function mount()
    {
        $this->config = Configuracao::current();
    }

    public function adquirir($id)
    {
        $this->id_global = $id;

        $this->confirm("Um pedido com o pix para pagamento será gerado, deseja realmente continuar ?", [
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'cancelButtonText' => 'Cancelar',
            'onConfirmed' => 'gerarPix',
            'onCancelled' => 'Cancelled',
            'confirmButtonText' => 'Sim',
        ]);
    }

    #[On('gerarPix')]
    public function gerarPix()
    {

        $plano = Plano::findOrFail($this->id_global);


        $hoje = date('Y-m-d');
        $hora = Carbon::now()->addMinutes(30)->format('H:i:s');
        $vencimento = $hoje . 'T' . $hora . '.000-04:00';
        $vencimentoBD = $hoje . ' ' . $hora;
        //criar pedido a pedido 
        
        $pedido = new Pedido();
        $pedido->vendedor_id = auth()->user()->id;
        if (\Illuminate\Support\Facades\Schema::hasColumn('pedidos', 'plano_id')) {
            $pedido->plano_id = $plano->id;
        }
        $pedido->valor = $plano->valor;
        $pedido->vencimento = $vencimentoBD;
        $pedido->periodo = $plano->periodo;
        $pedido->save();

        //Gerar no mercado pago 
        if ($this->config->tipo_recebimento == 'Mercado Pago') {

            $pedido->acess_token_mp = $this->config->acess_token_mp;

            $gerar = (new MpController)->gerarPix($pedido, $vencimento);
            if ($gerar['status'] == 400) {

                $pedido->delete();
                $this->alert('error', $gerar['mensagem'], ['position' => 'center']);
                return;
            }
            

        } elseif ($this->config->tipo_recebimento == 'Asaas') {

            $pedido->token_asaas = $this->config->token_asaas;

            $gerar = (new AsaasController)->gerarPix($pedido, $vencimentoBD);
            if ($gerar['status'] == 400) {

                $pedido->delete();
                $this->alert('error', $gerar['mensagem'], ['position' => 'center']);
                return;
            }


        } else {

            if (!$this->config->tipo || !$this->config->chave || !$this->config->beneficiario) {
                $pedido->delete();
                $this->alert('error', 'Recebimento desativado', ['position' => 'center']);
                return;
            }

            $gerar = (new PixStaticoController)->GerarPix($this->config->tipo, $this->config->chave, $this->config->beneficiario, $plano->valor, $this->config->nome);
            if ($gerar['status'] == 400) {

                $pedido->delete();
                $this->alert('error', $gerar['mensagem'], ['position' => 'center']);
                return;
            }
        }


        $pedido->identificador_pagamento = $gerar['id'];
        $pedido->qrcode = $gerar['qrcode'];
        $pedido->copia_e_cola = $gerar['copia_e_cola'];
        $pedido->tipo_recebimento = $this->config->tipo_recebimento;

        $pedido->save();

        $this->alert('info', 'Gerando pedido, Aguarde....', [
            'position' => 'center',
            'timer' => 15000,
            'toast' => false,
            'timerProgressBar' => true,
            'allowOutsideClick' => false,
        ]);

        $this->flash('success', 'Pedido Realizado com Sucesso', [
            'position' => 'center',
            'timer' => 9000,
            'toast' => true,
            'showConfirmButton' => true,
            'timerProgressBar' => true,
        ], '/pedido/' . $pedido->id);
    }

    public function render()
    {
        $dados = Plano::query()->ativos()->orderBy('ordem')->get();

        return view('livewire.planos.planos', ['dados' => $dados]);
    }
}

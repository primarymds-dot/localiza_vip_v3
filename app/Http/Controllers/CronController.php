<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Bancos\AsaasController;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Models\User;
use App\Support\ControleAcesso;
use App\Support\RepassePlanos;

class CronController extends Controller
{
    public function index()
    {
        $hora = date('H:i');
        $minuto = date('i');

        $this->verificarPedidoAsaasVencido();

        $this->buscarPedidoPago();

        return "OK";
    }

    public function buscarParaManterToken(){

        (new BuscarDadosController())->vac('35234032000', 'cpf','', true);
    }

    public function buscarPedidoPago()
    {

        $pedidos = Pedido::whereIn('status', ['Aguardando', 'Autorizado em processo', 'Em Processo'])->get();

        if (count($pedidos) > 0) {

            foreach ($pedidos as $pedido) {

                if ($pedido->identificador_pagamento) {

                    $url = "https://api.mercadopago.com/v1/payments/$pedido->identificador_pagamento";
                    $curl = curl_init();
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => $url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'GET',
                        CURLOPT_HTTPHEADER => array(
                            'Content-Type: application/json',
                            'Authorization: Bearer ' . $pedido->acess_token_mp,
                            'accept: application/json',
                        ),
                    ));

                    $res = curl_exec($curl);
                    $err = curl_error($curl);
                    curl_close($curl);
                    $resposta = json_decode($res);

                    if (isset($resposta->status)) {

                        $status = $resposta->status;

                        if ($status == 'approved' && $pedido->status != 'Aprovado') {
                            RepassePlanos::processarPagamentoPedido($pedido);
                            $pedido->data_pagamento = date('Y-m-d H:i:s');
                        }

                        if ($this->filtroBR($status) == 'Devolvido' && $pedido->status_reembolso != 'Aprovado') {

                            $pedido->status_reembolso = 'Aprovado';

                            $vendedor = User::find($pedido->vendedor_id);

                            if ($vendedor) {
                                $vendedor->saldo -= $pedido->valor;
                                $vendedor->save();
                            }

                            $pedido->data_devolucao_reembolso = date('Y-m-d H:i:s');
                        }

                        $pedido->status = $this->filtroBR($status);
                        $pedido->save();
                    }
                };
            }
        }
    }


    public function verificarPedidoAsaasVencido(){

        $pedidos = Pedido::where('tipo_recebimento', 'Asaas')->where('status','Aguardando')->where('vencimento', '<', date('Y-m-d H:i'))->get();

        if(count($pedidos) > 0){
            foreach($pedidos as $item){

                $cancelar = (new AsaasController)->cancelarCobranca($item);
                if($cancelar['status'] == 200){
                    $item->status = 'Cancelado';
                    $item->save();
                }
            }
        }

    }
   
}

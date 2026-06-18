<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Support\AutorizacaoRecurso;
use App\Support\RepassePlanos;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MpController extends Controller
{

    //dados cliete // banco ID //
    public $configuracao;

    public function __construct()
    {
        $this->configuracao = Configuracao::first();
    }



    public function consulta(Request $request, string $id)
    {
        $identificador_pagamento = $id;

        if (! AutorizacaoRecurso::podeConsultarPagamentoMp($identificador_pagamento)) {
            abort(403, 'Acesso não autorizado.');
        }

        $acess_token = $this->configuracao->acess_token_mp;

        if ($identificador_pagamento) {

            $url = "https://api.mercadopago.com/v1/payments/$identificador_pagamento";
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
                    'Authorization: Bearer ' . $acess_token,
                    'accept: application/json',
                ),
            ));

            $res = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            $resposta = json_decode($res);

            return $resposta;
        };

        return response('Erro ao acessar', 500);
    }

    public function filtroBR($value)
    {

        $result = 'Aguardando';
        switch ($value) {
            case 'approved':
                $result = 'Aprovado';
                break;
            case 'authorized':
                $result = 'Autorizado em processo';
                break;
            case 'in_process':
                $result = 'Em Processo';
                break;
            case 'rejected':
                $result = 'Cancelado';
                break;
            case 'cancelled':
                $result = 'Cancelado';
                break;
            case 'refunded':
                $result = 'Devolvido';
                break;


            default:
                $result = 'Aguardando';
                break;
        }

        return $result;
    }

    public function gerarPix($pedido, $vencimento)
    {
        $configuracao = Configuracao::first();
        $cliente = $pedido->vendedor;
        $url = ENV('APP_URL');

        $acess_token_mp = $pedido->acess_token_mp;

        if ($acess_token_mp) {

            $partesNome  = explode(" ", $cliente->nome);
            $cli_nome = $partesNome[0];
            $cli_sobrenome = 'Sobrenome';
            if (count($partesNome) > 1) {
                $cli_sobrenome = implode(" ", array_slice($partesNome, 1));
            }

            $corpo = array(
                "payment_method_id" => "pix",
                "description" => $cliente->nome,
                "notification_url" => $url . "/api/callbackmp/" . $pedido->id,
                "external_reference" => $pedido->id,
                "transaction_amount" => (float)$pedido->valor,
                "date_of_expiration" => $vencimento,
                "payer" => array(
                    "email" => 'clientes@clientes.com.br',
                    "first_name" => $cli_nome,
                    "last_name" => $cli_sobrenome,
                    "identification" => array(
                        "type" => 'CPF',
                        "number" => (string) $cliente->cpf_cnpj ?? '523.831.710-77'
                    ),
                    "address" => array(
                        "zip_code" => '20750000',
                        "street_name" => 'Rio de Janeiro',
                        "street_number" => 24999999999,
                        "neighborhood" => 'Centro',
                        "city" => 'Rio de Janeiro',
                        "federal_unit" => 'RJ',
                    ),
                ),

            );

            $body = json_encode($corpo);

            $url = 'https://api.mercadopago.com/v1/payments';
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $acess_token_mp,
                    'accept: application/json',
                    'X-Idempotency-Key: ' . uniqid() . date('d-m-Y'),
                ),
            ));

            $res = curl_exec($curl);
            curl_close($curl);
            $resposta = json_decode($res);
            $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if ($httpStatus > 300 || $httpStatus < 200) {
                return [
                    'retorno_erro' => true,
                    'status' => 400,
                    'titulo' => $resposta->error,
                    'mensagem' => $resposta->message,
                    'tipo' => 'Gerar Fatura MERCADO PAGO'
                ];
            }

            return  [
                'status' => 200,
                'id' => $resposta->id,
                'qrcode' => $resposta->point_of_interaction->transaction_data->qr_code_base64,
                'copia_e_cola' => $resposta->point_of_interaction->transaction_data->qr_code,
            ];
        }
        return  [
            'status' => 400,
            'mensagem' => "Acesse Token não encontrado",
        ];
    }

    public function callbackmp(Request $request)
    {
        // Log::info($request->all());
        $identificador_pagamento = (string)$request['id'];
        $pedido_id = $request->pedidoid;

        if ($pedido_id) {

            $pedido = Pedido::find($pedido_id);

            if ($pedido) {

                $acess_token_mp = $pedido->acess_token_mp;

                if ($identificador_pagamento) {


                    $url = "https://api.mercadopago.com/v1/payments/$identificador_pagamento";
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
                            'Authorization: Bearer ' . $acess_token_mp,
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
                            $pedido->data_devolucao_reembolso = date('Y-m-d H:i:s');
                        }

                        $pedido->status = $this->filtroBR($status);
                        $pedido->save();
                    }
                    return response('successo', 200);
                };
            }
        }

        return response('error', 500);
    }

    public function cancelarCobranca($pedido)
    {
        $corpo = array(
            "status" => "cancelled",
        );
        $body = json_encode($corpo);

        if ($pedido->identificador_pagamento) {

            $acess_token_mp = $this->configuracao->acess_token_mp;

            $url = 'https://api.mercadopago.com/v1/payments/' . $pedido->identificador_pagamento;
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'PUT ',
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $acess_token_mp,
                    'accept: application/json',
                ),
            ));

            $res = curl_exec($curl);
            curl_close($curl);
            $resposta = json_decode($res);
            $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);


            if ($httpStatus > 300 || $httpStatus < 200) {
                return [
                    'status' => 400,
                    'titulo' => 'Não pode excluir cobrança paga.',
                    'mensagem' => 'Não pode excluir cobrança paga.',
                ];
            }

            if (isset($resposta->status) && $resposta->status == 'approved') {

                return [
                    'status' => 400,
                    'titulo' => 'Não pode excluir cobrança paga.',
                    'mensagem' => 'Não pode excluir cobrança paga.',
                ];
            }

            return [
                'status' => 200,
            ];
        }

        
    }

    public function reembolso($pedido)
    {
        $acess_token_mp = $this->configuracao->acess_token_mp;

        if ($acess_token_mp) {

            $url = 'https://api.mercadopago.com/v1/payments/' . $pedido->identificador_pagamento . '/refunds';
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $acess_token_mp,
                    'accept: application/json',
                    'X-Idempotency-Key: ' . uniqid() . date('d-m-Y'),
                ),
            ));

            $res = curl_exec($curl);
            curl_close($curl);
            $resposta = json_decode($res);
            $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if ($httpStatus > 300 || $httpStatus < 200) {
                return [
                    'retorno_erro' => true,
                    'status' => 400,
                    'titulo' => $resposta->error,
                    'mensagem' => $resposta->message,
                    'tipo' => 'Reembolso MERCADO PAGO'
                ];
            }
            return  [
                'status' => 200,
                'status_reembolso' => $this->filtroBR($resposta->status),
                'identificador_reembolso' => $resposta->id
            ];
        }
        return  [
            'status' => 400,
            'mensagem' => "Acesse Token não encontrado",
        ];
    }

    public function consultarReembolso($pedido)
    {
        $acess_token_mp = $this->configuracao->acess_token_mp;

        if ($acess_token_mp) {

            $url = 'https://api.mercadopago.com/v1/payments/' . $pedido->identificador_pagamento . '/refunds/' . $pedido->identificador_reembolso;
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
                    'Authorization: Bearer ' . $acess_token_mp,
                    'accept: application/json',
                ),
            ));

            $res = curl_exec($curl);
            curl_close($curl);
            $resposta = json_decode($res);
            $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if ($httpStatus > 300 || $httpStatus < 200) {
                return [
                    'retorno_erro' => true,
                    'status' => 400,
                    'titulo' => $resposta->error,
                    'mensagem' => $resposta->message,
                    'tipo' => 'Reembolso MERCADO PAGO'
                ];
            }
            return  [
                'status' => 200,
                'status_reembolso' => $this->filtroBR($resposta->status),
                'identificador_reembolso' => $resposta->id
            ];
        }
        return  [
            'status' => 400,
            'mensagem' => "Acesse Token não encontrado",
        ];
    }
}

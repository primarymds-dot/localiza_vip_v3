<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Models\Transportadora;
use App\Support\RepassePlanos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class AsaasController extends Controller
{

    public function recuperarCliente($cpf, $token)
    {
        $url = 'https://www.asaas.com/api/v3/customers';

        $queryParams = [
            'cpfCnpj' => $cpf,
        ];

        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $token
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'GET',
                $url,
                [
                    'query' => $queryParams
                ]
            );

            $contents = $response->getBody()->getContents();

            $result = json_decode($contents);

            $dados = [
                'status' => 200,
                'result' => $result
            ];
            return $dados;
        } catch (RequestException $e) {
            $error = [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
            return $error;
        }
    }

    public function gerarIdCliente($cliente, $token)
    {
        $url = 'https://www.asaas.com/api/v3/customers';

        $postalCode = '74050-100';
        $address = 'Avenida Goiás';
        $addressNumber = '1158';
        $complement = 'Casa';
        $province = 'Setor Central';
        $email = 'conta@sistema.com.br';

        if (isset($cliente->email) && $cliente->email) {
            $email = (string) $cliente->email;
        }

        if (isset($cliente->cep) && $cliente->cep) {
            $postalCode = (string) $cliente->cep;
            $address = (string) $cliente->rua;
            $addressNumber = (string) $cliente->numero;
            $complement = (string) $cliente->complemento;
            $province = (string) $cliente->bairro;
        }

        $body =  array(
            "name" => (string) $cliente->nome,
            "email" => $email,
            "cpfCnpj" => (string) $cliente->cpf_cnpj ?? '208.104.857-45',
            "postalCode" => $postalCode,
            "address" => $address,
            "addressNumber" => $addressNumber,
            "complement" => $complement,
            "province" => $province,
            "externalReference" => (string) $cliente->id,
            "notificationDisabled" => true,
        );

        $body = json_encode($body);

        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $token
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'POST',
                $url,
                [
                    'body' => $body
                ]
            );

            $contents = $response->getBody()->getContents();
            $result = json_decode($contents);

            $dados = [
                'status' => 200,
                'result' => $result
            ];
            return $dados;
        } catch (RequestException $e) {
            $error = [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
            return $error;
        }
    }

    public function obterOPix($id, $token)
    {
        $url = "https://www.asaas.com/api/v3/payments/$id/pixQrCode";
        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $token
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'GET',
                $url,
                []
            );

            $contents = $response->getBody()->getContents();

            $resposta = json_decode($contents);

            return  [
                'status' => 200,
                'id' => $id,
                'qrcode' => $resposta->encodedImage,
                'copia_e_cola' => $resposta->payload,
            ];
        } catch (RequestException $e) {

            $error = [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
            return $error;
        }
    }


    public function filtroBR($value)
    {

        $result = 'Aguardando';
        switch ($value) {
            case 'PAYMENT_CREATED':
                $result = 'Aguardando';
                break;
            case 'PAYMENT_CONFIRMED':
                $result = 'Em Processo';
                break;
            case 'PAYMENT_RECEIVED':
                $result = 'Aprovado';
                break;
            case 'PAYMENT_ANTICIPATED':
                $result = 'Aprovado';
                break;
            case 'RECEIVED_IN_CASH':
                $result = 'Aprovado';
                break;
            case 'PAYMENT_DELETED':
                $result = 'Cancelado';
                break;
            default:
                $result = 'Aguardando';
                break;
        }
        return $result;
    }

    public function gerarPix($pedido, $vencimento)
    {
        $url = 'https://www.asaas.com/api/v3/payments';

        $cpf = preg_replace('/[^0-9]/', '', $pedido->vendedor->cpf_cnpj ?? '523.831.710-77');

        $recuperar_cliente = $this->recuperarCliente($cpf, $pedido->token_asaas);

        if ($recuperar_cliente['status'] == 200 && ($recuperar_cliente['result']->totalCount > 0)) {
            $id_unico_asaas = $recuperar_cliente['result']->data[0]->id;
        } else {
            $gerarIdCliente = $this->gerarIdCliente($pedido->vendedor, $pedido->token_asaas);
            if ($gerarIdCliente['status'] == 200 && isset($gerarIdCliente['result']->id)) {
                $id_unico_asaas = $gerarIdCliente['result']->id;
            } else {
                $error = [
                    'mensagem' => 'Não foi possivel gerar o id do cliente',
                    'status' => 404
                ];
                return $error;
            }
        }

        $body =  array(
            'customer' => $id_unico_asaas,
            'billingType' => 'PIX',
            'dueDate' => $vencimento,
            'value' =>  $pedido->valor,
            'description' => $pedido->vendedor->nome,
            'externalReference' => $pedido->id,
            'postalService' => false,
            "interest" => array(
                "value" => 5
            ),
            "fine" => array(
                "type" => "PERCENTAGE",
                "value" => 5
            )
        );

        $body = json_encode($body);

        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $pedido->token_asaas
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'POST',
                $url,
                [
                    'body' => $body
                ]
            );

            $contents = $response->getBody()->getContents();
            $resposta = json_decode($contents);


            return $this->obterOPix($resposta->id, $pedido->token_asaas);
        } catch (RequestException $e) {
            return  [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
        }
    }

    public function cancelarCobranca($pedido)
    {
        $token = $pedido->token_asaas;

        $url = 'https://www.asaas.com/api/v3/payments/' . $pedido->identificador_pagamento;
        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $token
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'DELETE',
                $url,
                []
            );

            $contents = $response->getBody()->getContents();

            $result = json_decode($contents);

            return  [
                'status' => 200,
            ];

        } catch (RequestException $e) {
            $error = [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
            return $error;
        }
    }

    public static function gerarWebhook()
    {
        $configuracao = Configuracao::first();
        $token = $configuracao->token_asaas;

        $url = 'https://www.asaas.com/api/v3/webhook';

        $body =  array(
            "url" => ENV('APP_URL') . "/api/callbackasaas",
            "email" => "contato@financas.click",
            "apiVersion" => "3",
            "enabled" => true,
            "interrupted" => false,
        );

        $body = json_encode($body);

        try {

            $guzzle = new Client([
                'headers' => [
                    'Content-Type' => 'application/json',
                    'access_token' => $token
                ],
                'verify' => false
            ]);

            $response = $guzzle->request(
                'POST',
                $url,
                [
                    'body' => $body
                ]
            );

            $contents = $response->getBody()->getContents();
            $result = json_decode($contents);

            return [
                'status' => 200,
            ];
        } catch (RequestException $e) {
            return [
                'mensagem' => $e->getMessage(),
                'status' => 400
            ];
        }
    }

    public function callbackasaas(Request $request)
    {
        $configuracao = Configuracao::first();

        $charge_id = $request['payment']['id'];

        if ($charge_id) {

            $pedido = Pedido::where('identificador_pagamento', $charge_id)->first();

            if ($pedido) {

                $status = $request['event'];

                if ($status == 'PAYMENT_RECEIVED' && $pedido->status != 'Aprovado') {
                    RepassePlanos::processarPagamentoPedido($pedido);
                    $pedido->data_pagamento = date('Y-m-d');
                    $pedido->status = $this->filtroBR($status);
                }

                if($status == 'PAYMENT_UPDATED'){

                    $pedido->vencimento = $request['payment']['dueDate'];

                    $obeterNovoPix = (new AsaasController)->obterOPix($charge_id,$configuracao->token_asaas);
                    if($obeterNovoPix['status'] == 200){
                      $pedido->qrcode = $obeterNovoPix['qrcode'];
                      $pedido->copia_e_cola = $obeterNovoPix['copia_e_cola'];
                    
                    }

                }
              
                $pedido->save();

                return response('successo', 200);
            }

            return response('sem entrada', 200);
        }

        return response('error', 500);
    }
}

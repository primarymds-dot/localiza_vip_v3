<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Piggly\Pix\Exceptions\EmvIdIsRequiredException;
use Piggly\Pix\Exceptions\InvalidEmvFieldException;
use Piggly\Pix\Exceptions\InvalidPixKeyException;
use Piggly\Pix\Exceptions\InvalidPixKeyTypeException;
use Piggly\Pix\StaticPayload;

class PixStaticoController extends Controller
{

    public function validarPix($keyType, $keyValue, $merchantName)
    {
        $keyType  = $this->tipo($keyType);
        $merchantCity = "Brasil";
        try {

            $payload =
                (new StaticPayload())
                ->setPixKey($keyType, $keyValue)
                ->setMerchantName($merchantName)
                ->setMerchantCity($merchantCity);

            $dados = ['status' => 200, 'mensagem' => ''];
            return $dados;
        } catch (InvalidPixKeyException $e) {
            $dados = ['status' => 404, 'mensagem' => 'chave pix está inválida'];
            return $dados;
        } catch (InvalidPixKeyTypeException $e) {
            $dados = ['status' => 404, 'mensagem' => 'chave pix está inválida'];
        } catch (InvalidEmvFieldException $e) {
            $dados = ['status' => 404, 'mensagem' => 'algum campo está inválido'];
        } catch (EmvIdIsRequiredException $e) {
            $dados = ['status' => 404, 'mensagem' => 'campo obrigatório não foi preenchido'];
        }
    }

    public function GerarPix($tipo, $chave, $beneficiario, $valor, $descricao)
    {
        $keyType  = $this->tipo($tipo);
        $keyValue = $chave;
        $merchantName = $beneficiario;
        $amount = $valor;
        $description = $descricao;
        $merchantCity = "Brasil";

        try {

            $payload =
                (new StaticPayload())
                ->setAmount($amount)
                ->setDescription($description)
                ->setPixKey($keyType, $keyValue)
                ->setMerchantName($merchantName)
                ->setMerchantCity($merchantCity);


            $dados = [
                'status' => 200,
                'barcode' => '',
                'id' => uniqid(),
                'qrcode' => $payload->getQRCode(),
                'copia_e_cola' =>  $payload->getPixCode(),
            ];


            return $dados;


        } catch (InvalidPixKeyException $e) {

            $error = [
                'retorno_erro' => true,
                'status' => 400,
                'titulo' => 'Chave Invalida',
                'mensagem' => 'Chave Invalida',
            ];


            return $error;

        } catch (InvalidPixKeyTypeException $e) {
            $error = [
                'retorno_erro' => true,
                'status' => 400,
                'titulo' => 'Chave Invalida',
                'mensagem' => 'Chave Invalida',
            ];

          

            return $error;
        } catch (InvalidEmvFieldException $e) {
            $error = [
                'retorno_erro' => true,
                'status' => 400,
                'titulo' => 'Requisição Invalida',
                'mensagem' => 'Requisição Invalida',
            ];

          

            return $error;
        } catch (EmvIdIsRequiredException $e) {
            $error = [
                'retorno_erro' => true,
                'status' => 400,
                'titulo' => 'Requisição Invalida',
                'mensagem' => 'Requisição Invalida',
            ];

          

            return $error;
        }
    }




    public function tipo($type)
    {

        switch ($type) {
            case 'E-mail':
                $keyType = 'email';
                break;
            case 'Telefone':
                $keyType = 'phone';
                break;
            case 'Documento':
                $keyType = 'document';
                break;
            case 'Chave':
                $keyType = 'random';
                break;
            default:
                $keyType = 'phone';
        }

        return $keyType;
    }
}

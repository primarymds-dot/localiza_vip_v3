<?php

namespace App\Support;

class ConsultaPublicaValidacao
{
    public static function validar(string $modulo, string $campo): ?string
    {
        return match (strtolower(trim($modulo))) {
            'cep' => self::validarCep($campo),
            'cnpj' => self::validarCnpj($campo),
            'ip' => self::validarIp($campo),
            default => null,
        };
    }

    private static function validarCep(string $campo): ?string
    {
        $dig = preg_replace('/\D/', '', $campo) ?? '';

        if ($dig === '') {
            return 'Informe um CEP para consulta.';
        }

        if (strlen($dig) !== 8) {
            return 'CEP inválido. Informe 8 dígitos.';
        }

        return null;
    }

    private static function validarCnpj(string $campo): ?string
    {
        $dig = preg_replace('/\D/', '', $campo) ?? '';

        if ($dig === '') {
            return 'Informe um CNPJ para consulta.';
        }

        if (strlen($dig) !== 14) {
            return 'CNPJ inválido. Informe 14 dígitos.';
        }

        return null;
    }

    private static function validarIp(string $campo): ?string
    {
        $ip = trim($campo);

        if ($ip === '') {
            return 'Informe um endereço IP para consulta.';
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return 'Endereço IP inválido.';
        }

        return null;
    }
}

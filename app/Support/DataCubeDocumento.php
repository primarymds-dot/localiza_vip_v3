<?php

namespace App\Support;

class DataCubeDocumento
{
    public static function apenasDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }

    public static function normalizarCpf(string $valor): ?string
    {
        $dig = self::apenasDigitos($valor);

        return strlen($dig) === 11 ? $dig : null;
    }

    public static function normalizarCnpj(string $valor): ?string
    {
        $dig = self::apenasDigitos($valor);

        return strlen($dig) === 14 ? $dig : null;
    }

    /**
     * @return 'cpf'|'cnpj'|null
     */
    public static function tipoDocumento(string $valor): ?string
    {
        $dig = self::apenasDigitos($valor);

        return match (strlen($dig)) {
            11 => 'cpf',
            14 => 'cnpj',
            default => null,
        };
    }

    /**
     * @return array{ddd: string, numero: string}|null
     */
    public static function parseTelefone(string $valor): ?array
    {
        $dig = self::apenasDigitos($valor);

        if (strlen($dig) < 10) {
            return null;
        }

        if (strlen($dig) === 11 && $dig[2] === '9') {
            return [
                'ddd' => substr($dig, 0, 2),
                'numero' => substr($dig, 2),
            ];
        }

        if (strlen($dig) >= 10) {
            return [
                'ddd' => substr($dig, 0, 2),
                'numero' => substr($dig, 2),
            ];
        }

        return null;
    }

    /**
     * Aceita "CPF|DD/MM/AAAA", "CPF, DD/MM/AAAA" ou somente CPF (data opcional).
     *
     * @return array{cpf: string, data_nascimento: string|null}|null
     */
    public static function parseCpfComDataNascimento(string $valor): ?array
    {
        $valor = trim($valor);

        foreach (['|', ';', ','] as $sep) {
            if (str_contains($valor, $sep)) {
                $partes = array_map('trim', explode($sep, $valor, 2));
                $cpf = self::normalizarCpf($partes[0] ?? '');

                if ($cpf === null) {
                    return null;
                }

                $data = self::normalizarDataNascimento($partes[1] ?? '');

                return [
                    'cpf' => $cpf,
                    'data_nascimento' => $data,
                ];
            }
        }

        $cpf = self::normalizarCpf($valor);

        if ($cpf === null) {
            return null;
        }

        return [
            'cpf' => $cpf,
            'data_nascimento' => null,
        ];
    }

    public static function normalizarDataNascimento(string $valor): ?string
    {
        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $valor)) {
            return $valor;
        }

        $dig = self::apenasDigitos($valor);

        if (strlen($dig) === 8) {
            return substr($dig, 0, 2) . '/' . substr($dig, 2, 2) . '/' . substr($dig, 4, 4);
        }

        return null;
    }
}

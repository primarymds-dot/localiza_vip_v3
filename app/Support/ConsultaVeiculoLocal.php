<?php

namespace App\Support;

class ConsultaVeiculoLocal
{
    public const MENSAGEM_NAO_ENCONTRADO = 'Veículo não encontrado na base de dados.';

    /**
     * @return list<string>
     */
    public static function modulos(): array
    {
        return ['placa', 'chassi', 'renavam'];
    }

    public static function ehModulo(string $modulo): bool
    {
        return in_array(strtolower(trim($modulo)), self::modulos(), true);
    }
}

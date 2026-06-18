<?php

namespace App\Services\Veiculo;

use App\Models\Externo\Veiculo;

class ConsultaVeiculoPorChassiService
{
    public function buscar(string $chassi): ?Veiculo
    {
        $normalizado = $this->normalizarChassi($chassi);

        if (strlen($normalizado) !== 17) {
            return null;
        }

        return Veiculo::query()
            ->where('chassi', $normalizado)
            ->first();
    }

    private function normalizarChassi(string $chassi): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($chassi)) ?? '';

        return strtoupper($limpo);
    }
}

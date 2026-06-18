<?php

namespace App\Services\Veiculo;

use App\Models\Externo\Veiculo;

class ConsultaVeiculoPorPlacaService
{
    public function buscar(string $placa): ?Veiculo
    {
        $normalizado = $this->normalizarPlaca($placa);

        if (strlen($normalizado) !== 7) {
            return null;
        }

        return Veiculo::query()
            ->where('placa', $normalizado)
            ->first();
    }

    private function normalizarPlaca(string $placa): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($placa)) ?? '';

        return strtoupper($limpo);
    }
}

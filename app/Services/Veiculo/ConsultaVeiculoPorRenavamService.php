<?php

namespace App\Services\Veiculo;

use App\Models\Externo\Veiculo;

class ConsultaVeiculoPorRenavamService
{
    public function buscar(string $renavam): ?Veiculo
    {
        $normalizado = $this->normalizarRenavam($renavam);

        if (strlen($normalizado) < 9) {
            return null;
        }

        $variantes = array_values(array_unique(array_filter([
            $normalizado,
            ltrim($normalizado, '0'),
        ])));

        return Veiculo::query()
            ->where(function ($query) use ($variantes) {
                foreach ($variantes as $variante) {
                    $query->orWhere('renavam', $variante);
                }
            })
            ->first();
    }

    private function normalizarRenavam(string $renavam): string
    {
        return preg_replace('/\D/', '', trim($renavam)) ?? '';
    }
}

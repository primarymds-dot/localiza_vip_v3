<?php

namespace App\Services\Veiculo;

use App\Models\Externo\Veiculo;

class ConsultaVeiculoService
{
    public function __construct(
        private readonly ConsultaVeiculoPorChassiService $consultaPorChassi,
        private readonly ConsultaVeiculoPorPlacaService $consultaPorPlaca,
    ) {}

    public function buscar(string $campo): ?Veiculo
    {
        $limpo = $this->normalizarCampo($campo);

        if (strlen($limpo) === 17) {
            return $this->consultaPorChassi->buscar($campo);
        }

        if ($this->ehFormatoPlaca($limpo)) {
            return $this->consultaPorPlaca->buscar($campo);
        }

        return null;
    }

    private function normalizarCampo(string $campo): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($campo)) ?? '';

        return strtoupper($limpo);
    }

    private function ehFormatoPlaca(string $limpo): bool
    {
        if (strlen($limpo) !== 7) {
            return false;
        }

        return (bool) preg_match('/^[A-Z]{3}[0-9]{4}$/', $limpo)
            || (bool) preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $limpo);
    }
}

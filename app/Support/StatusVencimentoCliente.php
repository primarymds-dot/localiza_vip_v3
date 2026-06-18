<?php

namespace App\Support;

use Carbon\Carbon;

class StatusVencimentoCliente
{
    /**
     * @return array{chave: string, emoji: string, rotulo: string}|null
     */
    public static function resolver(?string $dataVencimento): ?array
    {
        if ($dataVencimento === null || trim($dataVencimento) === '') {
            return null;
        }

        $agora = Carbon::now();
        $vencimento = Carbon::parse($dataVencimento);

        if ($vencimento->lte($agora)) {
            return [
                'chave' => 'vencido',
                'emoji' => '🔴',
                'rotulo' => 'Vencido',
            ];
        }

        if ($vencimento->lte($agora->copy()->addHours(12))) {
            return [
                'chave' => 'vencendo',
                'emoji' => '🟡',
                'rotulo' => 'Vence em menos de 12 horas',
            ];
        }

        return [
            'chave' => 'ativo',
            'emoji' => '🟢',
            'rotulo' => 'Ativo',
        ];
    }
}

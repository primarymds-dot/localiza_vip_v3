<?php

namespace App\Livewire\Traits;

trait ConversaoTrait
{
    public function converte($value)
    {
        $cleanedValue = str_replace('.', '', $value);
        $cleanedValue = str_replace(',', '.', $cleanedValue);

        return $cleanedValue;

    }

    public function exibirConverte($value)
    {
        return number_format($value, 2, ',', '.');
    }

    public function verificarMesDia($dia, $mes, $ano)
    {

        $maxDiasNoMes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);

        if ($dia > $maxDiasNoMes) {
            // Ajuste o dia para o último dia do mês
            $dia = $maxDiasNoMes;
            // Reconstrua a data ajustada
            $data = $ano."-".$mes."-".$dia;
        }

        $data = $ano."-".$mes."-".$dia;

        return $data;
    }


}

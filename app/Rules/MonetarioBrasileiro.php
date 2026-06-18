<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MonetarioBrasileiro implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Valida o formato monetário brasileiro

        if (!preg_match('/^\s*(?:[1-9]\d{0,2}(?:\.\d{3})*|0)(?:,\d{1,2})?$/', $value)) {
            $fail('O valor não corresponde ao formato monetário brasileiro.');
        }

        // Valida o número de casas decimais (até 10 casas decimais)
        $parts = explode(',', str_replace('.', '', $value));

        if (count($parts) > 1 && strlen($parts[0]) > 8) {
            $fail('O valor maximo é 99.999.999,99');
        }
        if (count($parts) > 1 && strlen($parts[1]) > 2) {
            $fail('O valor maximo é 99.999.999,99');
        }

    }
}

<?php

namespace App\Rules;

use App\Support\SenhaMaster;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SenhaMasterForte implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $erros = SenhaMaster::validar((string) $value);

        foreach ($erros as $erro) {
            $fail($erro);
        }
    }
}

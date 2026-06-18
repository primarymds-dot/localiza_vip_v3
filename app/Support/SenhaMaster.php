<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class SenhaMaster
{
    public const TAMANHO_MINIMO = 16;

    /**
     * @return list<string>
     */
    public static function validar(string $senha): array
    {
        $erros = [];

        if (mb_strlen($senha) < self::TAMANHO_MINIMO) {
            $erros[] = 'A senha deve ter no mínimo ' . self::TAMANHO_MINIMO . ' caracteres.';
        }

        if (! preg_match('/[a-z]/', $senha)) {
            $erros[] = 'A senha deve conter letras minúsculas.';
        }

        if (! preg_match('/[A-Z]/', $senha)) {
            $erros[] = 'A senha deve conter letras maiúsculas.';
        }

        if (! preg_match('/\d/', $senha)) {
            $erros[] = 'A senha deve conter números.';
        }

        if (! preg_match('/[^a-zA-Z0-9]/', $senha)) {
            $erros[] = 'A senha deve conter caracteres especiais.';
        }

        if (self::ehSenhaComum($senha)) {
            $erros[] = 'Esta senha é muito comum. Escolha outra mais segura.';
        }

        if (config('security.master_password_check_breached', true)) {
            try {
                $regra = Password::min(self::TAMANHO_MINIMO)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised();

                $validator = validator(
                    ['senha' => $senha],
                    ['senha' => [$regra]]
                );

                if ($validator->fails()) {
                    $erros[] = 'Esta senha aparece em vazamentos conhecidos. Escolha outra.';
                }
            } catch (\Throwable) {
                //
            }
        }

        return array_values(array_unique($erros));
    }

    public static function ehSenhaComum(string $senha): bool
    {
        return in_array(strtolower($senha), self::senhasComuns(), true);
    }

    public static function gerar(int $tamanho = 20): string
    {
        $tamanho = max($tamanho, self::TAMANHO_MINIMO);

        do {
            $minusculas = 'abcdefghijklmnopqrstuvwxyz';
            $maiusculas = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $numeros = '0123456789';
            $especiais = '!@#$%&*-_+=?';

            $senha = $minusculas[random_int(0, 25)]
                . $maiusculas[random_int(0, 25)]
                . $numeros[random_int(0, 9)]
                . $especiais[random_int(0, strlen($especiais) - 1)];

            $pool = $minusculas . $maiusculas . $numeros . $especiais;

            for ($i = 4; $i < $tamanho; $i++) {
                $senha .= $pool[random_int(0, strlen($pool) - 1)];
            }

            $senha = str_shuffle($senha);
        } while (count(self::validar($senha)) > 0);

        return $senha;
    }

    /**
     * @return list<string>
     */
    public static function senhasComuns(): array
    {
        return [
            '123456', '123456789', '12345678', 'password', 'senha', '102030',
            'master123', 'admin123', 'qwerty', 'abc123', '111111', '123123',
            'master@gmail.com', 'localizavip', 'localiza123', 'master102030',
            'password123', 'senha123', 'admin@123', '1234567890', '10203040',
            'mudar123', 'teste123', 'brasil123', 'vip123', 'master@123',
        ];
    }

    public static function usuarioEhMaster(?\App\Models\User $user): bool
    {
        return $user?->hasRole('Master') ?? false;
    }
}

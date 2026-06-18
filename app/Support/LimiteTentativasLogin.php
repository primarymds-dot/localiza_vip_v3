<?php



namespace App\Support;



use App\Models\User;

use Illuminate\Support\Facades\RateLimiter;



class LimiteTentativasLogin

{

    public const TIPOS = [

        'login' => 'login',

        'recuperacao_solicitar' => 'recuperacao_solicitar',

        'recuperacao_confirmar' => 'recuperacao_confirmar',

        'dois_fatores' => 'dois_fatores',

    ];



    public static function chaveIp(string $tipo, ?string $ip = null): string

    {

        return $tipo . ':ip:' . ($ip ?? request()->ip() ?? 'unknown');

    }



    public static function chaveEmail(string $tipo, ?string $email): string

    {

        $email = strtolower(trim((string) $email));



        return $tipo . ':email:' . md5($email !== '' ? $email : 'unknown');

    }



    public static function ativo(): bool

    {

        return (bool) config('security.login_rate_limit_enabled', true);

    }



    public static function excedido(string $tipo = self::TIPOS['login'], ?string $ip = null, ?string $email = null): bool

    {

        if (! self::ativo()) {

            return false;

        }



        $max = self::maxTentativas($tipo);



        if (RateLimiter::tooManyAttempts(self::chaveIp($tipo, $ip), $max)) {

            return true;

        }



        if ($email && RateLimiter::tooManyAttempts(self::chaveEmail($tipo, $email), $max)) {

            return true;

        }



        return false;

    }



    public static function segundosRestantes(string $tipo = self::TIPOS['login'], ?string $ip = null, ?string $email = null): int

    {

        $ipRestante = RateLimiter::availableIn(self::chaveIp($tipo, $ip));

        $emailRestante = $email

            ? RateLimiter::availableIn(self::chaveEmail($tipo, $email))

            : 0;



        return max($ipRestante, $emailRestante);

    }



    public static function registrarFalha(

        string $tipo = self::TIPOS['login'],

        ?string $ip = null,

        ?string $email = null,

        ?int $userId = null,

        ?array $detalhes = null

    ): void {

        if (! self::ativo()) {

            return;

        }



        $tentativasIp = RateLimiter::attempts(self::chaveIp($tipo, $ip)) + 1;

        $decay = self::decayProgressivo($tentativasIp);



        RateLimiter::hit(self::chaveIp($tipo, $ip), $decay);



        if ($email) {
            RateLimiter::hit(self::chaveEmail($tipo, $email), $decay);

            try {
                User::query()
                    ->where('email', strtolower(trim($email)))
                    ->increment('tentativas_login_falhas');
            } catch (\Throwable) {
                //
            }
        }



        EventoSeguranca::registrar(

            $tipo . '_falha',

            $userId,

            $email,

            array_merge(['tentativas_ip' => $tentativasIp], $detalhes ?? [])

        );

    }



    public static function limpar(string $tipo = self::TIPOS['login'], ?string $ip = null, ?string $email = null): void

    {

        RateLimiter::clear(self::chaveIp($tipo, $ip));



        if ($email) {

            RateLimiter::clear(self::chaveEmail($tipo, $email));

        }

    }



    public static function maxTentativas(string $tipo): int

    {

        return match ($tipo) {

            self::TIPOS['recuperacao_solicitar'] => (int) config('security.recovery_rate_limit', 5),

            self::TIPOS['recuperacao_confirmar'] => (int) config('security.recovery_rate_limit', 5),

            self::TIPOS['dois_fatores'] => (int) config('security.two_factor_rate_limit', 8),

            default => (int) config('security.login_rate_limit', 10),

        };

    }



    public static function decayProgressivo(int $tentativas): int

    {

        $base = (int) config('security.login_rate_decay_seconds', 60);



        if ($tentativas <= 3) {

            return $base;

        }



        if ($tentativas <= 6) {

            return $base * 2;

        }



        if ($tentativas <= 10) {

            return $base * 5;

        }



        return $base * 15;

    }

}



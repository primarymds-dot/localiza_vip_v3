<?php

namespace App\Support;

class TotpAutenticacao
{
    public static function gerarSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function validar(string $secret, string $codigo, int $janela = 1): bool
    {
        $codigo = preg_replace('/\s+/', '', $codigo) ?? '';

        if (! preg_match('/^\d{6}$/', $codigo)) {
            return false;
        }

        $timeSlice = (int) floor(time() / 30);

        for ($i = -$janela; $i <= $janela; $i++) {
            if (hash_equals(self::gerarCodigo($secret, $timeSlice + $i), $codigo)) {
                return true;
            }
        }

        return false;
    }

    public static function gerarCodigo(string $secret, ?int $timeSlice = null): string
    {
        $timeSlice ??= (int) floor(time() / 30);
        $key = self::base32Decode($secret);
        $time = pack('N*', 0, $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $otp = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % 1_000_000;

        return str_pad((string) $otp, 6, '0', STR_PAD_LEFT);
    }

    public static function uriProvisionamento(string $email, string $secret, string $emissor): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&digits=6&period=30',
            rawurlencode($emissor),
            rawurlencode($email),
            $secret,
            rawurlencode($emissor)
        );
    }

    private static function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';

        foreach (str_split($data) as $char) {
            $binary .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';

        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }

            $encoded .= $alphabet[bindec($chunk)];
        }

        return $encoded;
    }

    private static function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $binary = '';

        foreach (str_split($secret) as $char) {
            $pos = strpos($alphabet, $char);

            if ($pos === false) {
                continue;
            }

            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $decoded = '';

        foreach (str_split($binary, 8) as $chunk) {
            if (strlen($chunk) < 8) {
                break;
            }

            $decoded .= chr(bindec($chunk));
        }

        return $decoded;
    }
}

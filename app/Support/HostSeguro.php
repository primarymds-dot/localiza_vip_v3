<?php

namespace App\Support;

class HostSeguro
{
    public static function ehEnderecoIp(?string $host): bool
    {
        if ($host === null || $host === '') {
            return false;
        }

        $host = strtolower(trim($host));

        if (str_contains($host, ':') && str_starts_with($host, '[')) {
            $host = trim($host, '[]');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        return (bool) preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $host);
    }

    public static function hostCanonico(): ?string
    {
        $canonico = config('security.canonical_host');

        if (is_string($canonico) && $canonico !== '') {
            return strtolower($canonico);
        }

        $url = config('app.url');

        if (! is_string($url) || $url === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower($host) : null;
    }
}

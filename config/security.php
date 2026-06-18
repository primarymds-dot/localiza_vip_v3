<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTPS obrigatório
    |--------------------------------------------------------------------------
    |
    | Redireciona HTTP para HTTPS. Em produção com Cloudflare, combine com
    | TRUSTED_PROXIES para que X-Forwarded-Proto seja respeitado.
    |
    */

    'force_https' => (bool) env('FORCE_HTTPS', false),

    /*
    |--------------------------------------------------------------------------
    | Hosts confiáveis (TrustHosts)
    |--------------------------------------------------------------------------
    */

    'trust_hosts' => (bool) env('TRUST_HOSTS', false),

    /*
    | Hosts adicionais além do domínio de APP_URL (ex.: domínio apex + www).
    |
    | @var list<string>
    */
    'extra_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_HOSTS_EXTRA', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Proxies reversos / Cloudflare
    |--------------------------------------------------------------------------
    |
    | TRUSTED_PROXIES:
    |   - vazio: não confia em proxies (adequado para desenvolvimento local)
    |   - *: confia em todos (use apenas se o servidor aceita tráfego SOMENTE via Cloudflare)
    |   - lista separada por vírgula de IPs
    |
    */

    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'cloudflare_enabled' => (bool) env('CLOUDFLARE_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Proteção contra acesso direto ao IP
    |--------------------------------------------------------------------------
    |
    | Bloqueia requisições cujo Host é um endereço IP. Defina APP_CANONICAL_HOST
    | com o domínio público (ex.: painel.seudominio.com).
    |
    */

    'block_direct_ip' => (bool) env('BLOCK_DIRECT_IP_ACCESS', false),

    'canonical_host' => env('APP_CANONICAL_HOST'),

    /*
    |--------------------------------------------------------------------------
    | Headers de segurança HTTP
    |--------------------------------------------------------------------------
    */

    'security_headers' => (bool) env('SECURITY_HEADERS', true),

    'hsts' => [
        'enabled' => (bool) env('HSTS_ENABLED', false),
        'max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),
        'preload' => (bool) env('HSTS_PRELOAD', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Painel administrativo (rotas Master)
    |--------------------------------------------------------------------------
    |
    | Lista de IPs autorizados a acessar /configuracao, /modulos, /master etc.
    | Deixe vazio para não restringir por IP (apenas auth + role Master).
    |
    | @var list<string>
    */
    'admin_ip_allowlist' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_IP_ALLOWLIST', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Limite de tentativas de login (produção)
    |--------------------------------------------------------------------------
    */
    'login_rate_limit' => (int) env('LOGIN_RATE_LIMIT', 10),
    'login_rate_decay_seconds' => (int) env('LOGIN_RATE_DECAY_SECONDS', 60),
    'login_rate_limit_enabled' => (bool) env('LOGIN_RATE_LIMIT_ENABLED', true),
    'recovery_rate_limit' => (int) env('RECOVERY_RATE_LIMIT', 5),
    'recovery_code_ttl_minutes' => (int) env('RECOVERY_CODE_TTL_MINUTES', 15),
    'two_factor_rate_limit' => (int) env('TWO_FACTOR_RATE_LIMIT', 8),

    /*
    |--------------------------------------------------------------------------
    | Conta Master
    |--------------------------------------------------------------------------
    */

    'master_session_lifetime' => (int) env('MASTER_SESSION_LIFETIME', 60),
    'master_password_check_breached' => (bool) env('MASTER_PASSWORD_CHECK_BREACHED', true),

    /*
    |--------------------------------------------------------------------------
    | Token do cron HTTP (GET /api/cron)
    |--------------------------------------------------------------------------
    |
    | Defina CRON_SECRET e chame: /api/cron?token=SEU_TOKEN
    | ou envie o header X-Cron-Secret.
    |
    */

    'cron_secret' => (string) env('CRON_SECRET', ''),

];

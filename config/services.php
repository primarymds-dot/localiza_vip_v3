<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'turnstile' => [
        'key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
    ],

    'consulta_publica' => [
        'ca_bundle' => env('CURL_CA_BUNDLE'),
    ],

    'datacube' => [
        'url' => env('DATACUBE_URL', 'https://api.consultasdeveiculos.com'),
        'token' => env('DATACUBE_TOKEN'),
        'usuario' => env('DATACUBE_USUARIO'),
        'senha' => env('DATACUBE_SENHA'),
        'timeout' => (int) env('DATACUBE_TIMEOUT', 120),
        'consulta_completa_path' => env('DATACUBE_CONSULTA_COMPLETA_PATH', 'veiculos/bin-estadual'),
        'debitos_restricoes_path' => env('DATACUBE_DEBITOS_RESTRICOES_PATH', 'veiculos/bin-estadual'),
        'comunicacao_venda_path' => env('DATACUBE_COMUNICACAO_VENDA_PATH', 'veiculos/bin-estadual'),
        'gravame_completo_path' => env('DATACUBE_GRAVAME_COMPLETO_PATH', 'veiculos/gravames-v3'),
        'historico_proprietarios_avancado_path' => env('DATACUBE_HISTORICO_PROPRIETARIOS_AVANCADO_PATH', 'veiculos/historico-proprietario'),
        'leilao_avancado_path' => env('DATACUBE_LEILAO_AVANCADO_PATH', 'veiculos/leilao'),
        'debitos_estaduais_path' => env('DATACUBE_DEBITOS_ESTADUAIS_PATH', 'veiculos/bin-estadual'),
        'decodificacao_atpve_path' => env('DATACUBE_DECODIFICACAO_ATPVE_PATH', 'documentos/decodificar'),
        'registro_comunicacao_venda_path' => env('DATACUBE_REGISTRO_COMUNICACAO_VENDA_PATH', 'veiculos/comunicado_venda_v2'),
        'cancelamento_comunicacao_venda_path' => env('DATACUBE_CANCELAMENTO_COMUNICACAO_VENDA_PATH', 'veiculos/cancelar_comunicado_venda_v2'),
        'ca_bundle' => env('CURL_CA_BUNDLE'),
    ],

];

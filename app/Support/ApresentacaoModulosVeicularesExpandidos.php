<?php

namespace App\Support;

class ApresentacaoModulosVeicularesExpandidos
{
    /**
     * @var array<string, class-string>
     */
    private const MAPA = [
        'gravame_completo' => ApresentacaoGravameCompleto::class,
        'historico_proprietarios_avancado' => ApresentacaoHistoricoProprietariosAvancado::class,
        'leilao_avancado' => ApresentacaoLeilaoAvancado::class,
        'debitos_estaduais' => ApresentacaoDebitosEstaduais::class,
        'decodificacao_atpve' => ApresentacaoDecodificacaoAtpve::class,
        'registro_comunicacao_venda' => ApresentacaoRegistroComunicacaoVenda::class,
        'cancelamento_comunicacao_venda' => ApresentacaoCancelamentoComunicacaoVenda::class,
    ];

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::MAPA);
    }

    public static function ehModulo(string $modulo): bool
    {
        return array_key_exists(strtolower(trim($modulo)), self::MAPA);
    }

    /**
     * @return class-string|null
     */
    public static function classeApresentacao(string $modulo): ?string
    {
        return self::MAPA[strtolower(trim($modulo))] ?? null;
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(string $modulo, array $dados2): ?array
    {
        $classe = self::classeApresentacao($modulo);

        if ($classe === null || ! method_exists($classe, 'fromPayload')) {
            return null;
        }

        return $classe::fromPayload($dados2);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(string $modulo, array $dados): string
    {
        $classe = self::classeApresentacao($modulo);

        if ($classe === null || ! method_exists($classe, 'formatarTexto')) {
            return json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '';
        }

        return $classe::formatarTexto($dados);
    }
}

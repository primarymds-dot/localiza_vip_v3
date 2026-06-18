<?php

namespace App\Support;

final class ConsultaPublicaResult
{
    /**
     * @param  array<string, mixed>|null  $dados
     */
    public function __construct(
        public readonly bool $sucesso,
        public readonly ?array $dados,
        public readonly string $mensagem,
        public readonly ?int $httpStatus = null,
        public readonly ?string $erroTecnico = null,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function sucesso(array $dados, string $mensagem = 'Sucesso'): self
    {
        return new self(true, $dados, $mensagem);
    }

    public static function falha(
        string $mensagem,
        ?string $erroTecnico = null,
        ?int $httpStatus = null
    ): self {
        return new self(false, null, $mensagem, $httpStatus, $erroTecnico);
    }
}

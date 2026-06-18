<?php



namespace App\Support;



class ApresentacaoDebitosRestricoes

{

    public static function ehModulo(string $modulo): bool

    {

        return strtolower(trim($modulo)) === 'debitos_restricoes';

    }



    /**

     * @param  array<string, mixed>  $dados2

     * @return array<string, mixed>|null

     */

    public static function fromPayload(array $dados2): ?array

    {

        $result = $dados2['result'] ?? null;



        if (! is_array($result) || $result === []) {

            return null;

        }



        return self::normalizar($result, $dados2);

    }



    /**

     * @param  array<string, mixed>  $result

     * @param  array<string, mixed>  $meta

     * @return array<string, mixed>

     */

    public static function normalizar(array $result, array $meta = []): array

    {

        $debitos = self::bloco($result, 'debitos_estaduais');

        $restricoes = self::bloco($result, 'restricoes_e_impedimentos');

        $veiculo = self::bloco($result, 'dados_do_veiculo');



        $camposDebitos = self::filtrarCampos([

            'Débitos IPVA' => self::campo($debitos, ['debitosdeipva', 'ipva']),

            'Débitos Licenciamento' => self::campo($debitos, ['debitosdelicenciamento', 'licenciamento']),

            'Débitos Multas' => self::campo($debitos, ['debitosdemultas', 'multas']),

            'Multas RENAINF' => self::campo($debitos, ['multasrenainf']),

        ]);



        $camposRestricoes = self::filtrarCampos([

            'Situação do Veículo' => self::campo($restricoes, ['situacao_veiculo', 'situacao'])

                ?? self::campo($veiculo, ['situacao_veiculo', 'situacao']),

            'Restrições Administrativas' => self::restricaoAdministrativa($restricoes),

            'Restrições Judiciais' => self::restricaoJudicial($restricoes, $result),

        ]);



        $secoes = [];



        if ($camposDebitos !== []) {

            $secoes[] = [

                'titulo' => 'Débitos',

                'emoji' => '💰',

                'largura' => 'col-12',

                'icone' => 'fas fa-file-invoice-dollar',

                'campos' => $camposDebitos,

            ];

        }



        if ($camposRestricoes !== []) {

            $secoes[] = [

                'titulo' => 'Restrições e Situação',

                'emoji' => '📋',

                'largura' => 'col-12',

                'icone' => 'fas fa-clipboard-check',

                'campos' => $camposRestricoes,

            ];

        }



        return [

            'secoes' => $secoes,

            'raw' => $result,

            'meta' => $meta,

        ];

    }



    /**

     * @param  array<string, mixed>  $dados

     */

    public static function formatarTexto(array $dados): string

    {

        $linhas = ['=== DÉBITOS E RESTRIÇÕES ==='];



        foreach ($dados['secoes'] ?? [] as $secao) {

            $linhas[] = '';

            $emoji = $secao['emoji'] ?? '';

            $linhas[] = trim("{$emoji} " . strtoupper($secao['titulo']));



            foreach ($secao['campos'] as $label => $valor) {

                $linhas[] = "{$label}: {$valor}";

            }

        }



        return implode("\n", $linhas);

    }



    /**

     * @param  array<string, mixed>  $restricoes

     */

    private static function restricaoAdministrativa(array $restricoes): ?string

    {

        $texto = self::campo($restricoes, ['restricoes_administrativas', 'restricao_administrativa']);



        if ($texto !== null) {

            return $texto;

        }



        $geral = self::campo($restricoes, ['restricoes']);



        if ($geral === null) {

            return null;

        }



        if (self::contemIndicioJudicial($geral)) {

            return null;

        }



        return $geral;

    }



    /**

     * @param  array<string, mixed>  $restricoes

     * @param  array<string, mixed>  $result

     */

    private static function restricaoJudicial(array $restricoes, array $result): ?string

    {

        $direto = self::campo($restricoes, [

            'restricoes_judiciais',

            'restricao_judicial',

            'renajud',

            'restricao_renajud',

        ]);



        if ($direto !== null) {

            return $direto;

        }



        $geral = self::campo($restricoes, ['restricoes']);



        if ($geral !== null && self::contemIndicioJudicial($geral)) {

            return $geral;

        }



        return self::buscarRenajudNoResultado($result);

    }



    /**

     * @param  array<string, mixed>  $result

     */

    private static function buscarRenajudNoResultado(array $result): ?string

    {

        $encontrado = null;



        self::percorrerValores($result, function (mixed $valor, string $chave) use (&$encontrado): void {

            if ($encontrado !== null) {

                return;

            }



            $chaveLower = mb_strtolower($chave);



            if (

                str_contains($chaveLower, 'renajud')

                || str_contains($chaveLower, 'judicial')

            ) {

                if (is_scalar($valor) && trim((string) $valor) !== '') {

                    $encontrado = trim((string) $valor);

                }

            }

        });



        return $encontrado;

    }



    /**

     * @param  array<string, mixed>  $dados

     */

    private static function percorrerValores(array $dados, callable $callback, string $prefixo = ''): void

    {

        foreach ($dados as $chave => $valor) {

            $chaveStr = (string) $chave;

            $caminho = $prefixo === '' ? $chaveStr : "{$prefixo}.{$chaveStr}";



            $callback($valor, $chaveStr);



            if (is_array($valor)) {

                self::percorrerValores($valor, $callback, $caminho);

            }

        }

    }



    private static function contemIndicioJudicial(string $texto): bool

    {

        $lower = mb_strtolower($texto);



        return str_contains($lower, 'renajud')

            || str_contains($lower, 'judicial')

            || str_contains($lower, 'judici');

    }



    /**

     * @param  array<string, mixed>  $raw

     * @return array<string, mixed>

     */

    private static function bloco(array $raw, string $chave): array

    {

        $valor = $raw[$chave] ?? [];



        return is_array($valor) ? $valor : [];

    }



    /**

     * @param  array<string, mixed>  $raw

     * @param  array<int, string>  $chaves

     */

    private static function campo(array $raw, array $chaves): ?string

    {

        foreach ($chaves as $chave) {

            if (! array_key_exists($chave, $raw)) {

                continue;

            }



            $valor = $raw[$chave];



            if ($valor === null || $valor === '') {

                continue;

            }



            if (is_array($valor)) {

                $texto = json_encode($valor, JSON_UNESCAPED_UNICODE);



                if ($texto !== false && $texto !== '[]' && $texto !== '{}') {

                    return $texto;

                }



                continue;

            }



            $texto = trim((string) $valor);



            if ($texto !== '') {

                return $texto;

            }

        }



        return null;

    }



    /**

     * @param  array<string, string|null>  $campos

     * @return array<string, string>

     */

    private static function filtrarCampos(array $campos): array

    {

        return array_filter(

            $campos,

            fn ($valor) => $valor !== null && $valor !== ''

        );

    }

}



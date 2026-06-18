<?php



namespace App\Support;



use App\Models\Historico_consulta;

use App\Models\Modulo;

use App\Models\User;

use Illuminate\Support\Facades\DB;

use InvalidArgumentException;

use Throwable;



class CobrancaConsultaModulo

{

    public const TIPO_PLANO = 'plano';



    public const TIPO_PREPAGO = 'prepago';



    public static function ehPrePago(Modulo $modulo): bool

    {

        return strtolower(trim((string) ($modulo->tipo_cobranca ?? self::TIPO_PLANO))) === self::TIPO_PREPAGO;

    }



    public static function custoCreditos(Modulo $modulo): float

    {

        if (! self::ehPrePago($modulo)) {

            return 0.0;

        }



        return max(0, (float) ($modulo->valor ?? 0));

    }



    /**

     * Retorna mensagem de bloqueio ou null se pode consultar.

     */

    public static function verificarSaldo(User $user, Modulo $modulo, ?string $role = null): ?string

    {

        if ($role === 'Master' || ! self::ehPrePago($modulo)) {

            return null;

        }



        $custo = self::custoCreditos($modulo);



        if ($custo <= 0) {

            return null;

        }



        if ((float) $user->saldo < $custo) {

            $formatado = number_format($custo, 2, ',', '.');



            return "Saldo insuficiente para consultar o módulo "

                . strtoupper((string) $modulo->nome)

                . ". São necessários {$formatado} créditos.";

        }



        return null;

    }



    /**

     * @deprecated Preferir registrarSucessoPainel() após resposta válida da API.

     */

    public static function debitar(User $user, Modulo $modulo, ?string $role = null): void

    {

        if ($role === 'Master' || ! self::ehPrePago($modulo)) {

            return;

        }



        $custo = self::custoCreditos($modulo);



        if ($custo <= 0) {

            return;

        }



        DB::transaction(function () use ($user, $custo) {

            self::debitarSaldoUsuario((int) $user->id, $custo);

        });

    }



    public static function respostaComDadosValidos(array $buscar): bool

    {

        if ((int) ($buscar['status'] ?? 400) !== 200) {

            return false;

        }



        if (trim((string) ($buscar['dados'] ?? '')) !== '') {

            return true;

        }



        $dados2 = $buscar['dados2'] ?? null;



        if (! is_array($dados2)) {

            return false;

        }



        if (isset($dados2['dados']) && is_array($dados2['dados']) && $dados2['dados'] !== []) {

            return true;

        }



        if (isset($dados2['resultados']) && is_array($dados2['resultados']) && $dados2['resultados'] !== []) {

            foreach ($dados2['resultados'] as $resultado) {

                if ($resultado !== null && $resultado !== [] && $resultado !== '') {

                    return true;

                }

            }



            return false;

        }



        return false;

    }



    public static function mensagemFalha(array $buscar, ?Throwable $exception = null): string

    {

        if ($exception !== null) {

            return 'Falha de comunicação ao consultar. Tente novamente em instantes.';

        }



        $mensagem = trim((string) ($buscar['mensagem'] ?? ''));



        return $mensagem !== '' ? $mensagem : 'Dados não encontrado';

    }



    public static function statusFalha(string $mensagem): string
    {
        if (in_array($mensagem, [
            'Dados não encontrado',
            ConsultaVeiculoLocal::MENSAGEM_NAO_ENCONTRADO,
        ], true)) {
            return 'Dados não encontrado';
        }

        return 'Error';
    }



    public static function registrarFalhaPainel(

        int $vendedorId,

        int $consultanteId,

        Modulo $modulo,

        string $mensagem,

        ?string $role = null

    ): void {

        if ($role === 'Master') {

            return;

        }



        $historico = new Historico_consulta();

        $historico->vendedor_id = $vendedorId;

        $historico->consultante_id = $consultanteId;

        $historico->data = now();

        $historico->modulo = $modulo->nome;

        $historico->painel_ou_api = 'Painel';

        $historico->status = self::statusFalha($mensagem);

        $historico->mensagem = $mensagem;

        $historico->save();

    }



    public static function registrarSucessoPainel(

        User $user,

        Modulo $modulo,

        int $vendedorId,

        int $consultanteId,

        ?string $role = null

    ): void {

        if ($role === 'Master') {

            return;

        }



        DB::transaction(function () use ($user, $modulo, $vendedorId, $consultanteId) {

            $custo = self::custoCreditos($modulo);



            if ($custo > 0) {

                self::debitarSaldoUsuario((int) $user->id, $custo);

            }



            $historico = new Historico_consulta();

            $historico->vendedor_id = $vendedorId;

            $historico->consultante_id = $consultanteId;

            $historico->data = now();

            $historico->modulo = $modulo->nome;

            $historico->painel_ou_api = 'Painel';

            $historico->status = 'Sucesso';

            $historico->mensagem = 'Sucesso';



            if ($custo > 0) {

                $historico->valor = $custo;

            }



            $historico->save();

        });

    }



    public static function registrarFalhaApi(

        User $user,

        string $modulo,

        string $mensagem,

        int $vendedorId = 1

    ): void {

        $historico = new Historico_consulta();

        $historico->vendedor_id = $vendedorId;

        $historico->consultante_id = $user->id;

        $historico->data = now();

        $historico->modulo = $modulo;

        $historico->painel_ou_api = 'API';

        $historico->status = self::statusFalha($mensagem);

        $historico->mensagem = $mensagem;

        $historico->save();

    }



    public static function registrarSucessoApi(

        User $user,

        string $modulo,

        int $vendedorId = 1

    ): void {

        $historico = new Historico_consulta();

        $historico->vendedor_id = $vendedorId;

        $historico->consultante_id = $user->id;

        $historico->data = now();

        $historico->modulo = $modulo;

        $historico->painel_ou_api = 'API';

        $historico->status = 'Sucesso';

        $historico->mensagem = 'Sucesso';

        $historico->save();

    }



    /**

     * @return array{prepago: bool, custo: float, saldo: float|null, label: string}

     */

    public static function resumo(Modulo $modulo, ?User $user, ?string $role = null): array

    {

        $prepago = self::ehPrePago($modulo);

        $custo = self::custoCreditos($modulo);



        return [

            'prepago' => $prepago,

            'custo' => $custo,

            'saldo' => $role === 'Master' || ! $user ? null : (float) $user->saldo,

            'label' => $prepago ? 'Pré-pago' : 'Incluso no plano',

        ];

    }



    private static function debitarSaldoUsuario(int $userId, float $custo): void

    {

        $atualizado = User::query()->lockForUpdate()->find($userId);



        if (! $atualizado) {

            throw new InvalidArgumentException('Usuário não encontrado para débito de créditos.');

        }



        $saldo = (float) $atualizado->saldo;



        if ($saldo < $custo) {

            throw new InvalidArgumentException('Saldo insuficiente para concluir a cobrança da consulta.');

        }



        $atualizado->saldo = $saldo - $custo;

        $atualizado->save();

    }

}



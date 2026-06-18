<?php

namespace App\Support;

use App\Models\Pedido;
use App\Models\Plano;
use App\Models\User;
use Carbon\Carbon;

class SaudacaoPainel
{
    /**
     * @return array{
     *     mensagem: string,
     *     nome_exibicao: string,
     *     data_atual: string,
     *     creditos: float|null,
     *     exibir_creditos: bool,
     *     plano: string|null,
     *     exibir_plano: bool,
     *     dias_restantes: int|null,
     *     exibir_dias: bool,
     *     consultas_hoje_usado: int|null,
     *     consultas_hoje_limite: int|null,
     *     consultas_hoje_limite_atingido: bool,
     *     exibir_consultas_hoje: bool
     * }
     */
    public static function dados(User $user, ?string $role = null): array
    {
        $role ??= $user->roles->first()?->name ?? 'Master';
        $primeiroNome = self::primeiroNome($user);
        $mensagem = self::mensagemPorPerfil($role, $primeiroNome);

        $creditos = (float) ($user->saldo ?? 0);
        $plano = self::planoAtual($user);
        $diasRestantes = self::diasRestantesAcesso($user, $role);

        $exibirCreditos = in_array($role, ['Cliente', 'Vendedor', 'Revendedor', 'Sub-Revendedor'], true);
        $exibirPlano = $exibirCreditos && $plano !== null;
        $exibirDias = ControleAcesso::roleSujeitaVencimento($role) && $diasRestantes !== null;
        $resumoPlano = LimiteConsultaPlano::resumoUso($user, $role);
        $exibirConsultasHoje = $resumoPlano['ativo'] ?? false;

        return [
            'mensagem' => $mensagem,
            'nome_exibicao' => $primeiroNome,
            'data_atual' => Carbon::now(config('app.timezone'))->format('d/m/Y'),
            'creditos' => $creditos,
            'exibir_creditos' => $exibirCreditos,
            'plano' => $plano,
            'exibir_plano' => $exibirPlano,
            'dias_restantes' => $diasRestantes,
            'exibir_dias' => $exibirDias,
            'consultas_hoje_usado' => $exibirConsultasHoje ? (int) $resumoPlano['usado'] : null,
            'consultas_hoje_limite' => $exibirConsultasHoje ? (int) $resumoPlano['limite'] : null,
            'consultas_hoje_limite_atingido' => $exibirConsultasHoje && ($resumoPlano['limite_atingido'] ?? false),
            'exibir_consultas_hoje' => $exibirConsultasHoje,
        ];
    }

    private static function primeiroNome(User $user): string
    {
        $nome = trim((string) ($user->nome ?? ''));

        if ($nome === '') {
            $login = trim((string) ($user->login ?? ''));

            if ($login !== '') {
                return $login;
            }

            $email = strstr((string) ($user->email ?? ''), '@', true);

            return $email ?: 'Usuário';
        }

        $partes = preg_split('/\s+/', $nome) ?: [];

        return $partes[0] ?? 'Usuário';
    }

    private static function mensagemPorPerfil(string $role, string $nome): string
    {
        return match ($role) {
            'Master' => "Bem-vindo, {$nome}! Tenha um excelente dia.",
            'Vendedor', 'Revendedor' => "Bem-vindo, {$nome}! Boas vendas.",
            'Sub-Revendedor' => "Bem-vindo, {$nome}! Boas vendas.",
            'Cliente' => "Bem-vindo, {$nome}! Sua conta está pronta para consultas.",
            default => "Bem-vindo, {$nome}!",
        };
    }

    private static function planoAtual(User $user): ?string
    {
        $pedido = Pedido::query()
            ->where('cliente_utilizado_id', $user->id)
            ->where('status', 'Aprovado')
            ->orderByDesc('data_ativacao')
            ->orderByDesc('id')
            ->first();

        if (! $pedido) {
            return null;
        }

        $plano = Plano::query()
            ->where('valor', $pedido->valor)
            ->orderByDesc('periodo')
            ->first();

        if ($plano?->nome) {
            return (string) $plano->nome;
        }

        if ((float) ($pedido->valor ?? 0) > 0) {
            return 'Plano R$ ' . number_format((float) $pedido->valor, 2, ',', '.');
        }

        return null;
    }

    private static function diasRestantesAcesso(User $user, string $role): ?int
    {
        if (! ControleAcesso::roleSujeitaVencimento($role) || ! $user->data_vencimento) {
            return null;
        }

        $vencimento = Carbon::parse($user->data_vencimento, config('app.timezone'))->startOfDay();
        $hoje = Carbon::now(config('app.timezone'))->startOfDay();

        return max(0, (int) $hoje->diffInDays($vencimento, false));
    }
}

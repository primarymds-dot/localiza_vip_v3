<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EventoSeguranca;
use App\Support\MasterRoleAccess;
use App\Support\SenhaMaster;
use App\Support\SessaoUnica;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class UpdateMasterAccessCommand extends Command
{
    protected $signature = 'app:update-master
                            {--email= : Novo e-mail da conta Master}
                            {--password= : Nova senha da conta Master}
                            {--current-email= : E-mail atual da conta Master (opcional)}';

    protected $description = 'Atualiza e-mail e/ou senha da conta Master via terminal (recuperacao de acesso)';

    public function handle(): int
    {
        $novoEmail = $this->normalizarEmail($this->option('email'));
        $novaSenha = $this->option('password');
        $emailAtual = $this->normalizarEmail($this->option('current-email'));

        if ($novoEmail === null && ($novaSenha === null || $novaSenha === '')) {
            $this->error('Informe --email e/ou --password para atualizar a conta Master.');

            return self::FAILURE;
        }

        $master = $this->resolverContaMaster($emailAtual);

        if (! $master) {
            $this->error('Nenhuma conta Master encontrada.');

            return self::FAILURE;
        }

        if (! $master->hasRole('Master')) {
            MasterRoleAccess::ensure();
            $master->refresh();

            if (! $master->hasRole('Master')) {
                $this->error('O usuario informado nao possui role Master.');

                return self::FAILURE;
            }
        }

        if ($novaSenha !== null && $novaSenha !== '') {
            $erros = SenhaMaster::validar($novaSenha);

            if ($erros !== []) {
                foreach ($erros as $erro) {
                    $this->error($erro);
                }

                return self::FAILURE;
            }
        }

        if ($novoEmail !== null) {
            $validador = Validator::make(
                ['email' => $novoEmail],
                ['email' => 'required|email|max:250|unique:users,email,' . $master->id . ',id,deleted_at,NULL']
            );

            if ($validador->fails()) {
                foreach ($validador->errors()->all() as $erro) {
                    $this->error($erro);
                }

                return self::FAILURE;
            }
        }

        $alteraEmail = $novoEmail !== null && $novoEmail !== $master->email;
        $alteraSenha = $novaSenha !== null && $novaSenha !== '';

        if (! $alteraEmail && ! $alteraSenha) {
            $this->warn('Nenhuma alteracao necessaria (e-mail e senha ja estao nos valores informados).');

            return self::SUCCESS;
        }

        if (app()->environment('production') && ! $this->confirmarEmProducao($master, $alteraEmail, $alteraSenha)) {
            $this->warn('Operacao cancelada.');

            return self::FAILURE;
        }

        $emailAnterior = $master->email;
        $dados = [];

        if ($alteraEmail) {
            $dados['email'] = $novoEmail;
        }

        if ($alteraSenha) {
            $dados['password'] = Hash::make($novaSenha);
            $dados['sessao_ativa_id'] = null;
            $dados['tentativas_login_falhas'] = 0;
        }

        $master->forceFill($dados)->save();

        SessaoUnica::garantirColuna();

        if ($alteraSenha) {
            SessaoUnica::invalidar($master->fresh());
        }

        $this->registrarAuditoria($master->fresh(), $emailAnterior, $alteraEmail, $alteraSenha);

        $this->newLine();
        $this->info('Conta Master atualizada com sucesso.');
        $this->table(
            ['Campo', 'Valor'],
            [
                ['ID', (string) $master->id],
                ['E-mail', $master->email],
                ['E-mail alterado', $alteraEmail ? 'sim' : 'nao'],
                ['Senha alterada', $alteraSenha ? 'sim' : 'nao'],
                ['Role Master', $master->hasRole('Master') ? 'sim' : 'nao'],
            ]
        );

        if ($alteraSenha) {
            $this->line('Sessoes anteriores foram invalidadas. Faca login com a nova senha.');
        }

        return self::SUCCESS;
    }

    private function resolverContaMaster(?string $emailAtual): ?User
    {
        if ($emailAtual) {
            return User::withTrashed()
                ->where('email', $emailAtual)
                ->whereHas('roles', fn ($q) => $q->where('name', 'Master'))
                ->first();
        }

        $emailConfig = MasterRoleAccess::emailPrincipal();

        $porConfig = User::query()
            ->where('email', $emailConfig)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Master'))
            ->first();

        if ($porConfig) {
            return $porConfig;
        }

        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'Master'))
            ->orderBy('id')
            ->first();
    }

    private function normalizarEmail(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        return strtolower(trim($email));
    }

    private function confirmarEmProducao(User $master, bool $alteraEmail, bool $alteraSenha): bool
    {
        $partes = [];

        if ($alteraEmail) {
            $partes[] = 'e-mail';
        }

        if ($alteraSenha) {
            $partes[] = 'senha';
        }

        return $this->confirm(
            'Producao: atualizar ' . implode(' e ', $partes) . " da conta Master (ID {$master->id}, {$master->email})?",
            false
        );
    }

    private function registrarAuditoria(User $master, string $emailAnterior, bool $alteraEmail, bool $alteraSenha): void
    {
        $detalhes = [
            'origem' => 'cli',
            'comando' => 'app:update-master',
            'email_anterior' => $emailAnterior,
            'email_alterado' => $alteraEmail,
            'senha_alterada' => $alteraSenha,
        ];

        EventoSeguranca::registrar(
            'master_atualizado_cli',
            $master->id,
            $master->email,
            $detalhes
        );

        Log::info('Conta Master atualizada via CLI.', [
            'user_id' => $master->id,
            'email' => $master->email,
            'email_anterior' => $emailAnterior,
            'email_alterado' => $alteraEmail,
            'senha_alterada' => $alteraSenha,
        ]);
    }
}

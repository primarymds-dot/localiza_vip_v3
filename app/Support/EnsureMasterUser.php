<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class EnsureMasterUser
{
    public const EMAIL = 'master@gmail.com';

    public const PASSWORD = '';

    /**
     * Garante o usuário Master de emergência (idempotente).
     * Afeta somente o e-mail configurado em config('master.email').
     */
    public static function run(): User
    {
        return static::recover(forcePassword: false)['user'];
    }

    /**
     * Restaura o acesso Master: cria/restaura usuário, reativa conta e
     * opcionalmente redefine a senha. Não altera outros usuários.
     *
     * @return array{user: User, actions: array<int, string>, password_reset: bool}
     */
    public static function recover(bool $forcePassword = false, ?string $password = null): array
    {
        $email = static::recoveryEmail();
        $password ??= static::recoveryPassword();
        $actions = [];

        $master = User::withTrashed()->where('email', $email)->first();

        if ($master && $master->trashed()) {
            $master->restore();
            $actions[] = 'usuario restaurado (soft delete revertido)';
        }

        if (! $master) {
            $master = new User();
            $master->email = $email;
            $actions[] = 'usuario de emergencia criado';
        }

        $wasDesativado = $master->exists && $master->status === 'Desativado';

        $master->forceFill([
            'cpf_cnpj' => '000.000.000-00',
            'login' => 'master',
            'nome' => 'Master',
            'telefone' => '(99) 99999-9999',
            'status' => 'Ativado',
            'status_vendedor' => 'Ativado',
        ]);

        if ($wasDesativado) {
            $actions[] = 'status reativado';
        }

        $passwordReset = false;

        if ($forcePassword || ! $master->exists || ! Hash::check($password, (string) $master->password)) {
            if ($password === '') {
                $password = SenhaMaster::gerar();
                $actions[] = 'senha forte gerada automaticamente';
            } elseif (SenhaMaster::validar($password) !== []) {
                $password = SenhaMaster::gerar();
                $actions[] = 'senha forte gerada automaticamente (a anterior nao atendia aos requisitos)';
            }

            $master->forceFill([
                'password' => Hash::make($password),
            ]);
            $passwordReset = true;
            $actions[] = $forcePassword ? 'senha redefinida (--force)' : 'senha corrigida (hash invalido ou ausente)';
        }

        $master->save();

        $roleResult = MasterRoleAccess::ensure();

        if ($roleResult['linked'] ?? false) {
            $actions[] = 'role Master vinculada';
        }

        foreach ($roleResult['created'] ?? [] as $created) {
            $actions[] = "criado: {$created}";
        }

        static::writeDiagnosis($master->fresh());

        if (count($actions) > 0) {
            Log::info('Recuperacao de acesso Master executada.', [
                'email' => $email,
                'user_id' => $master->id,
                'actions' => $actions,
            ]);
        }

        return [
            'user' => $master->fresh(),
            'actions' => $actions,
            'password_reset' => $passwordReset,
            'senha_definida' => $passwordReset ? $password : null,
        ];
    }

    public static function recoveryEmail(): string
    {
        return (string) config('master.email', self::EMAIL);
    }

    public static function recoveryPassword(): string
    {
        return (string) config('master.password', self::PASSWORD);
    }

    public static function verify(?string $password = null): array
    {
        $email = static::recoveryEmail();
        $password ??= static::recoveryPassword();

        $master = User::where('email', $email)->first();

        if (! $master) {
            return [
                'ok' => false,
                'message' => "Usuario master nao encontrado na tabela users (email: {$email}).",
            ];
        }

        $hasRole = $master->hasRole('Master');
        $hashOk = Hash::check($password, (string) $master->password);
        $attemptOk = auth()->attempt([
            'email' => $email,
            'password' => $password,
        ], false);

        if ($attemptOk) {
            auth()->logout();
        }

        return [
            'ok' => $hasRole && $hashOk && $attemptOk,
            'user_id' => $master->id,
            'nome' => $master->nome,
            'email' => $master->email,
            'status' => $master->status,
            'ativo' => $master->status,
            'role' => $master->roles->first()?->name,
            'deleted_at' => $master->deleted_at,
            'has_role' => $hasRole,
            'hash_check' => $hashOk,
            'auth_attempt' => $attemptOk,
            'password_is_hashed' => Hash::isHashed((string) $master->password),
            'message' => $hasRole && $hashOk && $attemptOk
                ? 'Autenticacao do master validada.'
                : 'Falha na validacao da autenticacao do master.',
        ];
    }

    public static function writeDiagnosis(?User $master = null): void
    {
        $email = static::recoveryEmail();

        $master ??= User::withTrashed()->where('email', $email)->first();

        $role = null;
        if ($master && ! $master->trashed()) {
            $role = $master->roles()->first()?->name;
        }

        $storedPassword = $master ? (string) $master->password : null;

        $payload = [
            'ran_at' => date('c'),
            'user' => $master ? [
                'id' => $master->id,
                'nome' => $master->nome,
                'email' => $master->email,
                'status' => $master->status,
                'role' => $role,
                'deleted_at' => $master->deleted_at,
            ] : null,
            'password_is_hashed' => $storedPassword ? Hash::isHashed($storedPassword) : false,
        ];

        File::put(
            storage_path('logs/auth-diagnosis.json'),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}

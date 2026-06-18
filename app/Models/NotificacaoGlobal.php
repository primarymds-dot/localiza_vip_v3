<?php

namespace App\Models;

use App\Support\EnsureNotificacoesGlobais;
use App\Support\NotificacaoGlobalDepuracao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificacaoGlobal extends Model
{
    use HasFactory;

    protected $table = 'notificacoes_globais';

    protected $fillable = [
        'ativo',
        'titulo',
        'conteudo',
        'cor',
        'publico_alvo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'publico_alvo' => 'array',
    ];

    public static function current(): self
    {
        EnsureNotificacoesGlobais::garantir();

        $registro = static::query()->first();

        if ($registro) {
            return $registro;
        }

        return static::query()->create(static::defaultAttributes());
    }

    public static function salvarOuAtualizar(array $dados): self
    {
        EnsureNotificacoesGlobais::garantir();

        $dados['ativo'] = self::normalizarBooleano($dados['ativo'] ?? false);
        $dados['publico_alvo'] = self::normalizarPublicoAlvo($dados['publico_alvo'] ?? []);

        $registro = static::query()->first();

        if ($registro) {
            $registro->fill($dados);
            $registro->ativo = $dados['ativo'];
            $registro->save();

            $salvo = $registro->fresh() ?? $registro;

            NotificacaoGlobalDepuracao::registrarSalvamentoBanco($salvo);

            return $salvo;
        }

        $criado = static::query()->create(array_merge(static::defaultAttributes(), $dados));

        NotificacaoGlobalDepuracao::registrarSalvamentoBanco($criado);

        return $criado;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'ativo' => false,
            'titulo' => null,
            'conteudo' => null,
            'cor' => 'warning',
            'publico_alvo' => [],
        ];
    }

    public static function visivelPara(?User $user): ?self
    {
        $diagnostico = self::diagnosticoVisibilidade($user);

        return $diagnostico['notificacao'];
    }

    /**
     * @return array{
     *     notificacao: ?self,
     *     visivel: bool,
     *     motivo_null: ?string,
     *     etapas: list<array{label: string, ok: bool}>
     * }
     */
    public static function diagnosticoVisibilidade(?User $user): array
    {
        EnsureNotificacoesGlobais::garantir();

        $etapas = [];
        $notificacao = static::query()->first();

        $etapas[] = [
            'label' => 'Registro existe (visivelPara L78)',
            'ok' => $notificacao !== null,
        ];

        if (! $notificacao) {
            return [
                'notificacao' => null,
                'visivel' => false,
                'motivo_null' => 'NotificacaoGlobal.php:80 — nenhum registro em notificacoes_globais',
                'etapas' => $etapas,
            ];
        }

        $ativo = self::normalizarBooleano($notificacao->ativo);

        $etapas[] = [
            'label' => 'ativo normalizado é true (visivelPara L80)',
            'ok' => $ativo,
        ];

        if (! $ativo) {
            return [
                'notificacao' => null,
                'visivel' => false,
                'motivo_null' => 'NotificacaoGlobal.php:80-81 — ativo está false no banco',
                'etapas' => $etapas,
            ];
        }

        $temConteudo = trim((string) $notificacao->titulo) !== ''
            || trim((string) $notificacao->conteudo) !== '';

        $etapas[] = [
            'label' => 'titulo ou conteudo preenchido (visivelPara L84-88)',
            'ok' => $temConteudo,
        ];

        if (! $temConteudo) {
            return [
                'notificacao' => null,
                'visivel' => false,
                'motivo_null' => 'NotificacaoGlobal.php:84-88 — titulo e conteudo vazios',
                'etapas' => $etapas,
            ];
        }

        $user?->loadMissing('roles');
        $roles = $user?->roles->pluck('name')->filter()->values()->all() ?? [];

        $etapas[] = [
            'label' => 'usuário possui ao menos uma role',
            'ok' => $roles !== [],
        ];

        $publicoOk = $notificacao->visivelParaRoles($roles);

        $etapas[] = [
            'label' => 'público-alvo inclui role do usuário (visivelPara L94-95)',
            'ok' => $publicoOk,
        ];

        if (! $publicoOk) {
            $publico = self::normalizarPublicoAlvo($notificacao->publico_alvo);

            return [
                'notificacao' => null,
                'visivel' => false,
                'motivo_null' => 'NotificacaoGlobal.php:94-95 — público-alvo '
                    . json_encode($publico, JSON_UNESCAPED_UNICODE)
                    . ' não inclui roles '
                    . json_encode($roles, JSON_UNESCAPED_UNICODE),
                'etapas' => $etapas,
            ];
        }

        return [
            'notificacao' => $notificacao,
            'visivel' => true,
            'motivo_null' => null,
            'etapas' => $etapas,
        ];
    }

    /**
     * @param  list<string>  $roles
     */
    public function visivelParaRoles(array $roles): bool
    {
        if ($roles === []) {
            return false;
        }

        foreach ($roles as $role) {
            if ($this->visivelParaRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function visivelParaRole(?string $role): bool
    {
        $publico = self::normalizarPublicoAlvo($this->publico_alvo);

        if ($publico === []) {
            return false;
        }

        if (in_array('todos', $publico, true)) {
            return true;
        }

        if ($role === null || $role === '') {
            return false;
        }

        foreach (self::rolesEquivalentes($role) as $roleEquivalente) {
            if (in_array($roleEquivalente, $publico, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public static function rolesEquivalentes(?string $role): array
    {
        return match ($role) {
            'Vendedor', 'Revendedor', 'Sub-Revendedor' => ['Vendedor', 'Revendedor', 'Sub-Revendedor'],
            default => array_values(array_filter([(string) $role])),
        };
    }

    public static function normalizarBooleano(mixed $valor): bool
    {
        if (is_bool($valor)) {
            return $valor;
        }

        if (is_int($valor) || is_float($valor)) {
            return (int) $valor === 1;
        }

        if (is_string($valor)) {
            $normalizado = strtolower(trim($valor));

            if (in_array($normalizado, ['1', 'true', 'on', 'yes', 'sim'], true)) {
                return true;
            }

            if (in_array($normalizado, ['0', 'false', 'off', 'no', 'nao', 'não', ''], true)) {
                return false;
            }
        }

        return (bool) filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<string>
     */
    public static function normalizarPublicoAlvo(mixed $publico): array
    {
        if (is_string($publico)) {
            $decodificado = json_decode($publico, true);

            if (is_array($decodificado)) {
                $publico = $decodificado;
            } elseif (trim($publico) !== '') {
                $publico = [trim($publico)];
            } else {
                $publico = [];
            }
        }

        if (! is_array($publico)) {
            return [];
        }

        $lista = [];

        foreach ($publico as $item) {
            if (is_string($item) && $item !== '') {
                $lista[] = $item;
                continue;
            }

            if (is_scalar($item) && (string) $item !== '') {
                $lista[] = (string) $item;
            }
        }

        return array_values(array_unique($lista));
    }

    public function corAlerta(): string
    {
        $cores = ['primary', 'success', 'warning', 'danger', 'info'];

        return in_array($this->cor, $cores, true) ? $this->cor : 'warning';
    }
}

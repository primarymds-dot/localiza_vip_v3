<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */


    protected $fillable = [
        'nome',
        'cpf_cnpj',
        'telefone',
        'email',
        'login',
        'password',
        'img',
        'cep',
        'rua',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'uf',
        'status',
        'cnpj',
        'descricao',
        'credenciado_id',
        'nascimento',
        'sexo',
        'telefone2',
        'nome_telefone2',
        'instagram',
        'facebook',
        'como_conheceu',
        'saldo',
        'administrador_id',
        'token_asaas',
        'acess_token_mp',
        'status_vendedor',
        'vendedor_id',
        'plano_id',
        'data_vencimento',
        'modulos_api',
        'valor_api',
        'vencimento_api',
        'status_api',
        'limite_api',
        'sessao_ativa_id',
        'two_factor_secret',
        'two_factor_enabled',
        'ultimo_acesso_em',
        'ultimo_acesso_ip',
        'ultimo_acesso_dispositivo',
        'tentativas_login_falhas',
    ];



   
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'sessao_ativa_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'modulos_api' => 'array',
        'vencimento_api' => 'datetime',
        'valor_api' => 'decimal:2',
        'two_factor_secret' => 'encrypted',
        'two_factor_enabled' => 'boolean',
        'ultimo_acesso_em' => 'datetime',
        'codigo_recuperacao_expira_em' => 'datetime',
    ];


    public function getEnderecoCompletoAttribute(): string
    {
        return "{$this->rua} {$this->numero} - {$this->bairro}-{$this->cidade}/{$this->uf} ({$this->cep})";
    }

    public function getNomeCompletoAttribute(): string
    {
        return "{$this->nome} {$this->sobrenome}";
    }

    public function getArrobaAttribute(): string
    {
        $login = $this->login ?: strstr((string) $this->email, '@', true);

        return '@' . ($login ?: 'usuario');
    }
    

    public function vendedor()
    {
        return $this->hasOne(User::class, 'id', 'vendedor_id')->withTrashed();
    }

  
    public function getStatusMuterAttribute(): string
    {
        $result = '<span class="text-success">Ativado</span>';
        switch ($this->status) {
            case 'Ativado':
                $result = '<span class="text-success">Ativado</span>';
                break;
            case 'Desativado':
                $result = '<span class="text-danger">Desativado</span>';
                break;
            default:
                $result = '<span class="text-warning">Teste</span>';
                break;
        }

        return "{$result}";
    }
}

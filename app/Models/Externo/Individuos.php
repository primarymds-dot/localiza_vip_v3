<?php

namespace App\Models\Externo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Individuos extends Model
{
    use HasFactory;

    protected $connection = 'dados_externo';
    protected $table = 'individuos';

    protected $fillable = [
        'cpf',
        'nome',
        'sexo',
        'nacionalidade',
        'nascimento',
        'rg',
        'mae',
        'pai',
        'cnh',
        'vencimento',
        'categoria',
        'primeira_habilitacao',
        'renach',
        'numero_formulario',
    ];

    protected $casts = [
        'nascimento' => 'date',
        'vencimento' => 'date',
        'primeira_habilitacao' => 'date',
    ];

    public function telefones()
    {
        return $this->hasMany(Telefones::class, 'cpf', 'cpf');
    }

    public function emails()
    {
        return $this->hasMany(Emails::class, 'cpf', 'cpf');
    }

    public function enderecos()
    {
        return $this->hasMany(Enderecos::class, 'cpf', 'cpf');
    }
}

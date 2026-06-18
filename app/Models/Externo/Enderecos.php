<?php

namespace App\Models\Externo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enderecos extends Model
{
    use HasFactory;

    protected $connection = 'dados_externo';
    protected $table = 'enderecos';

    protected $fillable = [
        'cpf',
        'cep',
        'endereco',
        'bairro',
        'cidade',
        'uf',
        'complemento',
        'referencia',
        'numero',
    ];
}

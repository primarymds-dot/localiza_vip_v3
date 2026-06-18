<?php

namespace App\Models\Externo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Telefones extends Model
{
    use HasFactory;

    protected $connection = 'dados_externo';
    protected $table = 'telefones';

    protected $fillable = [
        'cpf',
        'telefone',
    ];

}

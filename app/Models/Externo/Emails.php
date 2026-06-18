<?php

namespace App\Models\Externo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Emails extends Model
{
    use HasFactory;

    protected $connection = 'dados_externo';
    protected $table = 'emails';

    protected $fillable = [
        'cpf',
        'email',
    ];
}

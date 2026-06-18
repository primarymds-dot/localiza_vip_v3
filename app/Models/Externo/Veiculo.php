<?php

namespace App\Models\Externo;

use Illuminate\Database\Eloquent\Model;

class Veiculo extends Model
{
    protected $connection = 'dados_externo';

    protected $table = 'veiculo';

    public $timestamps = false;

    protected $guarded = ['*'];
}

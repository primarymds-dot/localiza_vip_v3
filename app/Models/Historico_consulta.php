<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Historico_consulta extends Model
{
    use HasFactory;


    public function vendedor()
    {
        return $this->hasOne(User::class, 'id', 'vendedor_id')->withTrashed();
    }

    public function consultante()
    {
        return $this->hasOne(User::class, 'id', 'consultante_id')->withTrashed();
    }

  


    public function getStatusMuterAttribute(): string
    {
        $result = '<span class="text-success">Sucesso</span>';
        switch ($this->status) {
            case 'Sucesso':
                $result = '<span class="text-success ">Sucesso</span>';
                break;
            case 'Dados não encontrado':
                $result = '<span class="text-info ">Dados não encontrado</span>';
                break;
            case 'Error':
                $result = '<span class="text-danger ">Error</span>';
                break;
            default:
                $result = '<span class="text-success ">Sucesso</span>';
                break;
        }

        return "{$result}";
    }
}

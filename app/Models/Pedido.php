<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    public function cliente()
    {
        return $this->hasOne(User::class, 'id', 'cliente_utilizado_id')->withTrashed();
    }

    public function vendedor()
    {
        return $this->hasOne(User::class, 'id', 'vendedor_id')->withTrashed();
    }

    public function getStatusMuterAttribute(): string
    {
        $result = '<span class="text-warning">Aguardando</span>';
        switch ($this->status) {
            case 'Aprovado':
                $result = '<span class="text-success">Aprovado</span>';
                break;
            case 'Autorizado em processo':
                $result = '<span class="text-info">Autorizado em processo</span>';
                break;
            case 'Em Processo':
                $result = '<span class="text-info">Em Processo</span>';
                break;
            case 'Cancelado':
                $result = '<span class="text-danger">Cancelado</span>';
                break;
            case 'Devolvido':
                $result = '<span class="text-danger">Devolvido</span>';
                break;
            default:
                $result = '<span class="text-warning">Aguardando</span>';
                break;
        }

        return "{$result}";
    }

    public function getStatusMuterReembolsoAttribute(): string
    {
        if (!$this->status_reembolso) {
            return "---";
        } else {
            $result = '<span class="status-warning">Aguardando</span>';
            switch ($this->status_reembolso) {
                case 'Aprovado':
                    $result = '<span class="status-success">Aprovado</span>';
                    break;
                case 'Autorizado em processo':
                    $result = '<span class="status-info">Autorizado em processo</span>';
                    break;
                case 'Em Processo':
                    $result = '<span class="status-primary">Em Processo</span>';
                    break;
                case 'Cancelado':
                    $result = '<span class="status-danger">Cancelado</span>';
                    break;
                default:
                    $result = '<span class="status-warning">Aguardando</span>';
                    break;
            }

            return "{$result}";
        }
    }
}

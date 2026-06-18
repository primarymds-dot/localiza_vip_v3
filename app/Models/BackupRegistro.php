<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRegistro extends Model
{
    protected $table = 'backup_registros';

    protected $fillable = [
        'arquivo',
        'tamanho',
        'tipo',
        'status',
        'metodo',
        'resumo',
        'user_id',
        'mensagem_erro',
    ];

    protected $casts = [
        'resumo' => 'array',
        'tamanho' => 'integer',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tamanhoFormatado(): string
    {
        $bytes = $this->tamanho;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}

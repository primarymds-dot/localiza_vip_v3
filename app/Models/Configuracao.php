<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    use HasFactory;

    protected $table = 'configuracoes';

    protected $fillable = [
        'nome',
        'razao',
        'descricao',
        'cnpj',
        'whatsapp',
        'telefone',
        'email',
        'logo',
        'instancia',

        'cep',
        'rua',
        'numero',
        'complemento',
        'bairro' ,
        'cidade',
        'uf',
        'facebook',
        'instagram',
        'google',
        'twitter',
        'status',
        'whatsapp_perfil_nome',
        'whatsapp_perfil_imagem',
        'public_key_mp',
        'acess_token_mp',
        'token_asaas',

        'url_api_zap',
        'key_api_zap',

        'porcentagem_financeira',
        'porcentagem_administrativa',
        
        'termos',
        'politicas',
        'url_vps',

        'tipo_recebimento',

        'beneficiario',
        'tipo',
        'chave',



    ];

    public static function current(): self
    {
        $config = static::first();

        if ($config) {
            return $config;
        }

        return static::firstOrCreate(
            ['nome' => 'buscar'],
            static::defaultAttributes()
        );
    }

    public static function defaultAttributes(): array
    {
        return [
            'nome' => config('app.name', 'Localiza VIP'),
            'descricao' => '',
            'instancia' => 'buscar',
            'termos' => '',
            'politicas' => '',
        ];
    }

}

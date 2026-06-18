<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
    
            $table->unsignedBigInteger('vendedor_id')->nullable();
            $table->foreign('vendedor_id')->references('id')->on('users');

            $table->string('utilizado')->default('Não')->nullable();

            $table->unsignedBigInteger('cliente_utilizado_id')->nullable();
            $table->foreign('cliente_utilizado_id')->references('id')->on('users');

            $table->decimal('valor',10,2)->default(0)->nullable();

            $table->decimal('valor_revenda',10,2)->default(0)->nullable();
            
            $table->integer('periodo')->default(0)->nullable();

            $table->dateTime('vencimento')->nullable();
            $table->dateTime('data_ativacao')->nullable();

            $table->dateTime('data_pagamento')->nullable();
         
            $table->string('identificador_pagamento')->nullable();
            $table->string('status')->nullable()->default('Aguardando'); //Aguardando /Em Processo / Aprovado / Cancelado
            $table->longText('qrcode')->nullable();
            $table->text('copia_e_cola')->nullable();

            //Dados do reembolso
            $table->string('identificador_reembolso')->nullable();
            $table->dateTime('data_criacao_reembolso')->nullable();
            $table->dateTime('data_devolucao_reembolso')->nullable();
            $table->string('status_reembolso')->nullable();

            //tipo de recebimento
            $table->string('tipo_recebimento')->default('Manual')->nullable();//Manual / Mercado Pago / Asaas

            //mp
            $table->text('acess_token_mp')->nullable();

            //asaas
            $table->text('token_asaas')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};

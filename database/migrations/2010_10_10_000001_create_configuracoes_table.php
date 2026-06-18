<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuracoes', function (Blueprint $table) {
            $table->id();

            $table->string('nome')->nullable();
            $table->string('descricao')->nullable();

            $table->string('razao')->nullable();
            $table->string('cnpj')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('telefone')->nullable();
            $table->string('email')->nullable();

            $table->string('cep', 20)->nullable();
            $table->string('rua')->nullable();
            $table->string('numero', 100)->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cidade')->nullable();
            $table->string('uf', 50)->nullable();

            $table->text('facebook')->nullable();
            $table->text('instagram')->nullable();
            $table->text('google')->nullable();
            $table->text('twitter')->nullable();

            $table->string('logo')->nullable()->default('padrao.jpg');

            $table->text('url_api_zap')->nullable();
            $table->text('key_api_zap')->nullable();
            $table->text('url_vps')->nullable();
       
            //Whatsapp
            $table->text('instancia')->nullable();
            $table->text('qrcode')->nullable();
            $table->string('status')->nullable()->default('close');
            $table->text('whatsapp_perfil_nome')->nullable();
            $table->text('whatsapp_perfil_imagem')->nullable();
            
            //pix 
            $table->string('beneficiario')->nullable();
            $table->integer('pix')->default(1)->nullable(); //1 , 0
            $table->string('tipo')->nullable();
            $table->text('chave')->nullable();

            //Assas
            $table->text('token_asaas')->nullable();
           
            //MP
            $table->text('acess_token_mp')->nullable();

            //tipo de recebimento
            $table->string('tipo_recebimento')->default('Manual')->nullable();
         
            $table->longText('termos')->nullable();
            $table->longText('politicas')->nullable();
            
            $table->timestamps();


        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
    }
};

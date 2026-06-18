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
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('nome')->nullable();
            $table->string('cpf_cnpj')->nullable();

            $table->string('login')->nullable();
            $table->string('password')->nullable();

            $table->string('email')->nullable();
            $table->string('telefone')->nullable();

            $table->date('nascimento')->nullable();
            $table->string('sexo')->nullable();

            $table->string('telefone2')->nullable();
            $table->string('nome_telefone2')->nullable();
            $table->string('instagram')->nullable();
            $table->string('facebook')->nullable();

            $table->string('img',500)->nullable()->default('padrao.jpg');

            $table->string('cep', 20)->nullable();
            $table->string('rua')->nullable();
            $table->string('numero', 100)->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cidade')->nullable();
            $table->string('uf', 50)->nullable();

            $table->text('descricao')->nullable();

            $table->decimal('saldo', 10, 2)->default(0)->nullable();

            $table->string('codigo_recuperacao')->nullable();

            //pix
            $table->string('beneficiario')->nullable();
            $table->integer('pix')->default(1)->nullable(); //1 , 0
            $table->string('tipo')->nullable();
            $table->text('chave')->nullable();

            //Assas
            $table->text('token_asaas')->nullable();

            //MP
            $table->text('acess_token_mp')->nullable();

            //
            //
            $table->string('status_vendedor')->default('Ativado')->nullable();
            $table->string('status')->default('Desativado')->nullable(); //Ativado / Desativado / Teste

            $table->dateTime('data_vencimento')->nullable();



            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

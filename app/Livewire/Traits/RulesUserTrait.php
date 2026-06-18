<?php

namespace App\Livewire\Traits;

use App\Http\Controllers\ModulosController;
use App\Rules\MonetarioBrasileiro;
use App\Rules\SenhaMasterForte;
use App\Models\User;
use Illuminate\Validation\Rule;

trait RulesUserTrait
{
    public function rulesMasterStore()
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,NULL,id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,NULL,id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => ['nullable', 'max:250', new SenhaMasterForte()],
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesMasterUpdate($id)
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,' . $id . ',id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,' . $id . ',id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => ['nullable', 'max:250', new SenhaMasterForte()],
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesAdmStore()
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,NULL,id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,NULL,id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => 'nullable|max:250',
            'user.status_vendedor' => 'required|in:Ativado,Desativado',
            'user.data_vencimento' => $this->regrasVencimentoVendedor(),

        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesAdmUpdate($id)
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,' . $id . ',id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,' . $id . ',id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => 'nullable|max:250',
            'user.status_vendedor' => 'required|in:Ativado,Desativado',
            'user.data_vencimento' => $this->regrasVencimentoVendedor(),
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }


    public function rulesColaboradortore()
    {
        $rules = [
            'user.vendedor_id' => 'required',
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,NULL,id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,NULL,id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => 'nullable|max:250',
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesColaboradorUpdate($id)
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,' . $id . ',id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,' . $id . ',id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => 'nullable|max:250',
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    public function rulesColaboradorUpdatePeloMaster($id)
    {
        $rules = [
            'user.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'user.email' => 'required|email|unique:users,email,' . $id . ',id,deleted_at,NULL',
            'user.telefone' => 'nullable|max:20|unique:users,telefone,' . $id . ',id,deleted_at,NULL',
            'user.nome' => 'required|string|min:3|max:250',
            'user.password' => 'nullable|max:250',
            'user.data_vencimento' => 'nullable|date'
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }


    public function rulesPlanoApiUsuario()
    {
        $rules = [
            'user.modulos_api' => 'required|array|min:1',
            'user.modulos_api.*' => ['required', 'string', Rule::in(ModulosController::moduloApi())],
            'user.valor_api' => ['required', new MonetarioBrasileiro],
            'user.vencimento_api' => 'required|date',
            'user.limite_api' => 'required|integer|min:1|max:100000',
            'user.status_api' => 'required|in:Ativado,Inativo',
        ];

        $this->validate($rules, null, $this->renameAttributesUser());
    }
    

    public function rulesPerfilUpdate($id)
    {
        $rules = [
            'perfil.cpf_cnpj' => 'nullable|formato_cpf_ou_cnpj|cpf_ou_cnpj|max:20',
            'perfil.email' => 'required|email|unique:users,email,' . $id . ',id,deleted_at,NULL',
            'perfil.telefone' => 'nullable|max:20|unique:users,telefone,' . $id . ',id,deleted_at,NULL',
            'perfil.nome' => 'required|string|min:3|max:250',
            'perfil.password' => $this->regraSenhaPerfil($id),
            'imgInput' => 'nullable|sometimes|image|max:5024',
        ];

        $renameAtributtos = $this->renameAttributesUser();

        $this->validate($rules, null, $renameAtributtos);
    }

    protected function regraSenhaPerfil($id): array
    {
        if (User::find($id)?->hasRole('Master')) {
            return ['nullable', 'max:250', new SenhaMasterForte()];
        }

        return ['nullable', 'max:250'];
    }

    protected function regrasVencimentoVendedor(): array
    {
        return [
            Rule::requiredIf(fn () => ($this->user['status_vendedor'] ?? '') === 'Ativado'),
            'nullable',
            'date',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (($this->user['status_vendedor'] ?? '') !== 'Ativado' || ! $value) {
                    return;
                }

                if (strtotime((string) $value) <= time()) {
                    $fail('A data de vencimento deve ser futura para vendedores ativos.');
                }
            },
        ];
    }

    public function renameAttributesUser(): array
    {
        return [
            'user.login' => 'Login',
            'user.cpf_cnpj' => 'CPF',
            'user.nome' => 'Nome',
            'user.email' => 'E-mail',
            'user.telefone' => 'Whatsapp',
            'user.cep' => 'CEP',
            'user.rua' => 'Endereço',
            'user.numero' => 'Número',
            'user.complemento' => 'Complemento',
            'user.bairro' => 'Bairro',
            'user.cidade' => 'Cidade',
            'user.uf' => 'UF',
            'user.password' => 'Senha',
            'user.img' => 'Imagem',
            'user.escola_id' => 'Escola',
            'imgInput' => 'Imagem',
            'imgInputCliente' => 'Imagem',
            'user.credenciado_id' => 'Credenciados',
            'user.telefone2' => 'Telefone 2',
            'user.nome_telefone2' => 'Dono',
            'user.instagram' => 'Instagram',
            'user.facebook' => 'Facebook',
            'user.como_conheceu' => 'Como conheceu?',
            'user.saldo' => 'Saldo',
            'user.administrador_id' => 'Administrador',
            'user.data_vencimento' => 'Data de vecimento',

            'perfil.cpf_cnpj' =>  'CPF',
            'perfil.login' => 'Login',
            'perfil.nome' => 'Nome',
            'perfil.email' => 'E-mail',
            'perfil.telefone' => 'Whatsapp',
            'perfil.password' => 'Senha',


            'user.modulos_api' => 'Módulos',
            'user.valor_api' => 'Valor do plano',
            'user.vencimento_api' => 'Vencimento',
            'user.limite_api' => 'Limite diário de requisições',
            'user.status_api' => 'Status do plano',

        ];
    }
}

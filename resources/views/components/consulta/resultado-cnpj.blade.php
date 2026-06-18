@props(['dados'])

<div class="consulta-publica-resultado">
    <div class="row g-3">
        <x-consulta.secao titulo="Identificação" icone="fas fa-building" largura="col-md-6">
            <x-consulta.campo label="CNPJ" :valor="$dados['cnpj'] ?? null" />
            <x-consulta.campo label="Razão Social" :valor="$dados['razao_social'] ?? null" />
            <x-consulta.campo label="Nome Fantasia" :valor="$dados['nome_fantasia'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Situação" icone="fas fa-clipboard-check" largura="col-md-6">
            <x-consulta.campo label="Situação Cadastral" :valor="$dados['descricao_situacao_cadastral'] ?? null" />
            <x-consulta.campo label="Data Situação" :valor="$dados['data_situacao_cadastral'] ?? null" />
            <x-consulta.campo label="Porte" :valor="$dados['porte'] ?? null" />
            <x-consulta.campo label="Atividade" :valor="$dados['cnae_fiscal_descricao'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Endereço" icone="fas fa-map-marked-alt" largura="col-md-6">
            <x-consulta.campo label="Logradouro" :valor="trim(($dados['descricao_tipo_de_logradouro'] ?? '') . ' ' . ($dados['logradouro'] ?? '') . ', ' . ($dados['numero'] ?? '')) ?: null" />
            <x-consulta.campo label="Complemento" :valor="$dados['complemento'] ?? null" />
            <x-consulta.campo label="Bairro" :valor="$dados['bairro'] ?? null" />
            <x-consulta.campo label="Município / UF" :valor="trim(($dados['municipio'] ?? '') . ' / ' . ($dados['uf'] ?? ''), ' /') ?: null" />
            <x-consulta.campo label="CEP" :valor="$dados['cep'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Contato" icone="fas fa-phone" largura="col-md-6">
            <x-consulta.campo label="Telefone 1" :valor="$dados['ddd_telefone_1'] ?? null" />
            <x-consulta.campo label="Telefone 2" :valor="$dados['ddd_telefone_2'] ?? null" />
            <x-consulta.campo label="E-mail" :valor="$dados['email'] ?? null" />
            <x-consulta.campo label="Início Atividade" :valor="$dados['data_inicio_atividade'] ?? null" />
        </x-consulta.secao>
    </div>
</div>

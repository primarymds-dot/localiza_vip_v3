@props(['dados'])

<div class="consulta-publica-resultado">
    <div class="row g-3">
        <x-consulta.secao titulo="Endereço" icone="fas fa-map-marker-alt" largura="col-md-6">
            <x-consulta.campo label="Logradouro" :valor="$dados['logradouro'] ?? null" />
            <x-consulta.campo label="Complemento" :valor="$dados['complemento'] ?? null" />
            <x-consulta.campo label="Unidade" :valor="$dados['unidade'] ?? null" />
            <x-consulta.campo label="Bairro" :valor="$dados['bairro'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Localização" icone="fas fa-city" largura="col-md-6">
            <x-consulta.campo label="CEP" :valor="$dados['cep'] ?? null" />
            <x-consulta.campo label="Cidade" :valor="$dados['localidade'] ?? null" />
            <x-consulta.campo label="UF" :valor="$dados['uf'] ?? null" />
            <x-consulta.campo label="Estado" :valor="$dados['estado'] ?? null" />
            <x-consulta.campo label="Região" :valor="$dados['regiao'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Referência" icone="fas fa-info-circle" largura="col-12">
            <x-consulta.campo label="IBGE" :valor="$dados['ibge'] ?? null" />
            <x-consulta.campo label="DDD" :valor="$dados['ddd'] ?? null" />
            <x-consulta.campo label="SIAFI" :valor="$dados['siafi'] ?? null" />
        </x-consulta.secao>
    </div>
</div>

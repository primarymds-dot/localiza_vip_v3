@props(['dados'])

<div class="consulta-publica-resultado">
    <div class="row g-3">
        <x-consulta.secao titulo="Endereço IP" icone="fas fa-network-wired" largura="col-md-4">
            <x-consulta.campo label="IP consultado" :valor="$dados['query'] ?? null" destaque />
        </x-consulta.secao>

        <x-consulta.secao titulo="Localização" icone="fas fa-globe-americas" largura="col-md-4">
            @if (filled($dados['country'] ?? null))
                <x-consulta.campo
                    label="País"
                    :valor="($dados['country'] ?? '') . (filled($dados['countryCode'] ?? null) ? ' (' . $dados['countryCode'] . ')' : '')"
                />
            @endif
            <x-consulta.campo label="Região" :valor="$dados['regionName'] ?? null" />
            <x-consulta.campo label="Cidade" :valor="$dados['city'] ?? null" />
            <x-consulta.campo label="CEP" :valor="$dados['zip'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Coordenadas" icone="fas fa-crosshairs" largura="col-md-4">
            <x-consulta.campo label="Latitude" :valor="$dados['lat'] ?? null" />
            <x-consulta.campo label="Longitude" :valor="$dados['lon'] ?? null" />
            <x-consulta.campo label="Fuso horário" :valor="$dados['timezone'] ?? null" />
        </x-consulta.secao>

        <x-consulta.secao titulo="Rede" icone="fas fa-server" largura="col-12">
            <x-consulta.campo label="ISP" :valor="$dados['isp'] ?? null" />
            <x-consulta.campo label="Organização" :valor="$dados['org'] ?? null" />
            <x-consulta.campo label="ASN" :valor="$dados['as'] ?? null" />
        </x-consulta.secao>
    </div>
</div>

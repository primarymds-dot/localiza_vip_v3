@props(['compacta' => false])

<div @class([
    'table-responsive consulta-tabela-wrapper',
    'consulta-tabela-wrapper--compacta' => $compacta,
])>
    <table class="table consulta-tabela mb-0">
        <thead>
            <tr>
                <th scope="col" class="consulta-tabela__th-campo">Campo</th>
                <th scope="col" class="consulta-tabela__th-valor">Valor</th>
            </tr>
        </thead>
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>

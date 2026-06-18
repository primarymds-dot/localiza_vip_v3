@props(['label', 'valor', 'destaque' => false])

@if (filled($valor) && $valor !== '—')
    <tr>
        <th scope="row" @class(['consulta-tabela__campo', 'consulta-tabela__campo--destaque' => $destaque])>
            {{ $label }}
        </th>
        <td @class(['consulta-tabela__valor', 'consulta-tabela__valor--destaque' => $destaque])>
            {{ $valor }}
        </td>
    </tr>
@endif

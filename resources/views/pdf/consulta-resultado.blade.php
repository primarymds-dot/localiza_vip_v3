<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f1f2b; }
        .header { border-bottom: 2px solid #83d8ae; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 6px; font-size: 20px; color: #1f1f2b; }
        .meta { color: #666; font-size: 11px; }
        .secao { margin-bottom: 18px; page-break-inside: avoid; }
        .secao h2 { font-size: 14px; color: #83d8ae; margin: 0 0 8px; border-bottom: 1px solid #e8e8e8; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 8px; vertical-align: top; border-bottom: 1px solid #f0f0f0; }
        td.label { width: 35%; font-weight: bold; color: #555; }
        pre { white-space: pre-wrap; font-family: DejaVu Sans Mono, monospace; font-size: 11px; background: #f7f7f7; padding: 12px; border-radius: 6px; }
        .footer { margin-top: 24px; font-size: 10px; color: #999; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $titulo }}</h1>
        <div class="meta">
            Consulta: <strong>{{ $campo }}</strong> |
            Emitido em: {{ $data }} |
            Usuário: {{ $usuario }}
        </div>
    </div>

    @if (!empty($secoesVeicular))
        @foreach ($secoesVeicular as $secao)
            <div class="secao">
                <h2>{{ $secao['titulo'] }}</h2>
                <table>
                    @foreach ($secao['campos'] as $label => $valor)
                        <tr>
                            <td class="label">{{ $label }}</td>
                            <td>{{ $valor }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    @elseif (!empty($secoesPublico))
        @foreach ($secoesPublico as $secao)
            @if (!empty($secao['campos']))
                <div class="secao">
                    <h2>{{ $secao['secao'] }}</h2>
                    <table>
                        @foreach ($secao['campos'] as $label => $valor)
                            <tr>
                                <td class="label">{{ $label }}</td>
                                <td>{{ $valor }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        @endforeach
    @else
        <pre>{{ $texto }}</pre>
    @endif

    <div class="footer">{{ config('app.name') }} — Documento gerado automaticamente</div>
</body>
</html>

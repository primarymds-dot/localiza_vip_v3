@props(['texto'])

@php
    use Carbon\Carbon;

    $labelsIndividuo = [
        'cpf' => 'CPF',
        'nome' => 'Nome',
        'sexo' => 'Sexo',
        'nacionalidade' => 'Nacionalidade',
        'nascimento' => 'Data Nascimento',
        'rg' => 'RG',
        'mae' => 'Mãe',
        'pai' => 'Pai',
        'cnh' => 'CNH',
        'vencimento' => 'Vencimento CNH',
        'categoria' => 'Categoria CNH',
        'primeira_habilitacao' => 'Primeira Habilitação',
        'renach' => 'RENACH',
        'numero_formulario' => 'Nº Formulário',
    ];

    $labelsEndereco = [
        'cep' => 'CEP',
        'endereco' => 'Endereço',
        'numero' => 'Número',
        'complemento' => 'Complemento',
        'bairro' => 'Bairro',
        'cidade' => 'Cidade',
        'uf' => 'UF',
        'referencia' => 'Referência',
    ];

    $datasIndividuo = ['nascimento', 'vencimento', 'primeira_habilitacao'];

    $formatarValor = static function ($chave, $valor) use ($datasIndividuo) {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_bool($valor)) {
            return $valor ? 'Sim' : 'Não';
        }

        if (is_array($valor)) {
            return json_encode($valor, JSON_UNESCAPED_UNICODE);
        }

        $texto = trim((string) $valor);

        if ($texto === '' || $texto === '—') {
            return null;
        }

        if (in_array($chave, $datasIndividuo, true)) {
            try {
                return Carbon::parse($texto)->format('d/m/Y');
            } catch (\Throwable) {
                return $texto;
            }
        }

        if ($chave === 'cpf' && preg_match('/^\d{11}$/', preg_replace('/\D/', '', $texto))) {
            $dig = preg_replace('/\D/', '', $texto);

            return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $dig) ?: $texto;
        }

        return $texto;
    };

    $montarCampos = static function (array $dados, array $labels) use ($formatarValor) {
        $campos = [];

        foreach ($labels as $chave => $label) {
            if (! array_key_exists($chave, $dados)) {
                continue;
            }

            $valor = $formatarValor($chave, $dados[$chave]);

            if ($valor !== null) {
                $campos[$label] = $valor;
            }
        }

        return $campos;
    };

    $payload = json_decode((string) $texto, true);
    $resultados = [];
    $paginacao = null;
    $modulo = null;

    if (is_array($payload)) {
        $resultados = is_array($payload['resultados'] ?? null) ? $payload['resultados'] : [];
        $paginacao = is_array($payload['paginacao'] ?? null) ? $payload['paginacao'] : null;
        $modulo = $payload['modulo'] ?? null;
    }
@endphp

<div class="consulta-publica-resultado consulta-payload-resultado">
    @if ($resultados !== [])
        @if ($paginacao)
            <div class="consulta-payload-meta mb-3">
                <span class="badge consulta-payload-badge">
                    Página {{ $paginacao['pagina'] ?? 1 }}
                    de {{ (int) ceil(max(1, (int) ($paginacao['total'] ?? 1)) / max(1, (int) ($paginacao['por_pagina'] ?? 1))) }}
                    · {{ $paginacao['total'] ?? count($resultados) }} registro(s)
                </span>
            </div>
        @endif

        @foreach ($resultados as $indice => $item)
            @php
                $numero = $indice + 1;
                $total = count($resultados);
                $individuo = is_array($item['individuo'] ?? null) ? $item['individuo'] : [];
                $telefones = is_array($item['telefones'] ?? null) ? $item['telefones'] : [];
                $emails = is_array($item['emails'] ?? null) ? $item['emails'] : [];
                $enderecos = is_array($item['enderecos'] ?? null) ? $item['enderecos'] : [];
                $cpfItem = $item['cpf'] ?? ($individuo['cpf'] ?? null);

                if ($cpfItem && ! isset($individuo['cpf'])) {
                    $individuo['cpf'] = $cpfItem;
                }

                $camposIndividuo = $montarCampos($individuo, $labelsIndividuo);
            @endphp

            @if ($total > 1)
                <div class="consulta-payload-divisor">
                    <span>Resultado {{ $numero }} de {{ $total }}</span>
                </div>
            @endif

            <div class="row g-3 {{ $indice < $total - 1 ? 'mb-3' : '' }}">
                @if ($camposIndividuo !== [])
                    <div class="col-12">
                        <x-consulta.secao titulo="Dados Pessoais" icone="fas fa-user" largura="col-12">
                            <x-consulta.campos-linha :campos="$camposIndividuo" />
                        </x-consulta.secao>
                    </div>
                @endif

                @if ($telefones !== [])
                    <div class="col-md-6">
                        <x-consulta.secao titulo="Telefones" icone="fas fa-phone" largura="col-12">
                            @foreach ($telefones as $telIndex => $tel)
                                @php $camposTel = $montarCampos($tel, ['telefone' => 'Telefone ' . ($telIndex + 1)]); @endphp
                                <x-consulta.campos-linha :campos="$camposTel" />
                            @endforeach
                        </x-consulta.secao>
                    </div>
                @endif

                @if ($emails !== [])
                    <div class="col-md-6">
                        <x-consulta.secao titulo="E-mails" icone="fas fa-envelope" largura="col-12">
                            @foreach ($emails as $emailIndex => $email)
                                @php $camposEmail = $montarCampos($email, ['email' => 'E-mail ' . ($emailIndex + 1)]); @endphp
                                <x-consulta.campos-linha :campos="$camposEmail" />
                            @endforeach
                        </x-consulta.secao>
                    </div>
                @endif

                @foreach ($enderecos as $endIndex => $endereco)
                    @php $camposEndereco = $montarCampos($endereco, $labelsEndereco); @endphp
                    @if ($camposEndereco !== [])
                        <div class="col-md-6">
                            <x-consulta.secao
                                :titulo="'Endereço' . (count($enderecos) > 1 ? ' ' . ($endIndex + 1) : '')"
                                icone="fas fa-map-marker-alt"
                                largura="col-12"
                            >
                                <x-consulta.campos-linha :campos="$camposEndereco" />
                            </x-consulta.secao>
                        </div>
                    @endif
                @endforeach

                @if ($camposIndividuo === [] && $telefones === [] && $emails === [] && $enderecos === [])
                    <div class="col-12">
                        <x-consulta.secao titulo="Registro" icone="fas fa-id-card" largura="col-12">
                            <x-consulta.campo label="CPF" :valor="$formatarValor('cpf', $cpfItem)" />
                        </x-consulta.secao>
                    </div>
                @endif
            </div>
        @endforeach
    @else
        <x-consulta.resultado-texto :texto="$texto" />
    @endif
</div>

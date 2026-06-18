@props(['saudacao' => []])



@php

    $mensagem = $saudacao['mensagem'] ?? null;

@endphp



@if ($mensagem)

    <div class="col-12">

        <div class="saudacao-painel" role="status" aria-live="polite">

            <p class="saudacao-painel__mensagem mb-0">{{ $mensagem }}</p>



            <div class="saudacao-painel__meta">

                @if (!empty($saudacao['data_atual']))

                    <span class="saudacao-painel__item">

                        <i class="far fa-calendar-alt" aria-hidden="true"></i>

                        {{ $saudacao['data_atual'] }}

                    </span>

                @endif



                @if (!empty($saudacao['exibir_creditos']))

                    <span class="saudacao-painel__item">

                        <i class="fas fa-coins" aria-hidden="true"></i>

                        {{ number_format((float) ($saudacao['creditos'] ?? 0), 2, ',', '.') }} créditos

                    </span>

                @endif



                @if (!empty($saudacao['exibir_plano']) && !empty($saudacao['plano']))

                    <span class="saudacao-painel__item">

                        <i class="fas fa-layer-group" aria-hidden="true"></i>

                        {{ $saudacao['plano'] }}

                    </span>

                @endif



                @if (!empty($saudacao['exibir_dias']) && isset($saudacao['dias_restantes']))

                    <span class="saudacao-painel__item">

                        <i class="far fa-clock" aria-hidden="true"></i>

                        {{ (int) $saudacao['dias_restantes'] }} {{ (int) $saudacao['dias_restantes'] === 1 ? 'dia' : 'dias' }} de acesso

                    </span>

                @endif

                @if (!empty($saudacao['exibir_consultas_hoje']))
                    <span class="saudacao-painel__item @if(!empty($saudacao['consultas_hoje_limite_atingido'])) text-warning @endif">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        Consultas hoje: {{ (int) $saudacao['consultas_hoje_usado'] }}/{{ (int) $saudacao['consultas_hoje_limite'] }}
                        @if (!empty($saudacao['consultas_hoje_limite_atingido']))
                            · Limite diário atingido.
                        @endif
                    </span>
                @endif

            </div>

        </div>

    </div>

@endif


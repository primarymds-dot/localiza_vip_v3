@props(['modulo', 'resumo' => []])



@php

    $emManutencao = $modulo->estaEmManutencao();

    $limiteAtingido = (bool) ($resumo['limite_atingido'] ?? false);

    $semAcessoPlano = (bool) ($resumo['sem_acesso_plano'] ?? false);

    $isento = (bool) ($resumo['isento'] ?? false);

    $bloqueadoPorLimite = $limiteAtingido && ! $isento;

    $bloqueadoPorPlano = $semAcessoPlano && ! $isento;

    $clicavel = (bool) ($resumo['clicavel'] ?? true) && ! $emManutencao && ! $bloqueadoPorLimite && ! $bloqueadoPorPlano;

    $exibirStats = (bool) ($resumo['exibir_stats'] ?? true);

    $titulo = $modulo->titulo_exibicao;

    $descricao = $modulo->descricao_exibicao;

@endphp



<div class="col-md-2 col-12 modulo-card-wrap" wire:key="modulo-home-{{ $modulo->id }}">

    @if ($emManutencao)

        <div class="card contact-card card-bg card-a modulo-card-manutencao h-100"

            wire:click="avisoManutencao"

            role="button"

            tabindex="0"

            wire:keydown.enter="avisoManutencao"

            aria-disabled="true">

            <span class="modulo-badge-manutencao">MANUTENÇÃO</span>

            <div class="card-body text-center d-flex flex-column modulo-card-body">

                <img src="{{ $modulo->imagem_url }}" alt="{{ $titulo }}"

                    class="modulo-card-img">

                <div class="text-white mt-2 flex-grow-1">

                    <h6 class="modulo-card-title">{{ $titulo }}</h6>

                    @if ($descricao)

                        <p class="modulo-card-descricao small text-white-50 mb-1">{{ $descricao }}</p>

                    @endif

                    @if ($exibirStats)

                        @include('components.modulo._card-stats', ['resumo' => $resumo])

                    @endif

                </div>

                <button type="button" class="btn btn-sm btn-secondary modulo-btn-indisponivel w-100" disabled>

                    Indisponível

                </button>

            </div>

        </div>

    @elseif ($bloqueadoPorPlano)

        <div class="card contact-card card-bg card-a modulo-card-limite h-100"

            wire:click="avisoSemAcessoPlano"

            role="button"

            tabindex="0"

            wire:keydown.enter="avisoSemAcessoPlano"

            aria-disabled="true">

            <div class="card-body text-center d-flex flex-column modulo-card-body">

                <img src="{{ $modulo->imagem_url }}" alt="{{ $titulo }}"

                    class="modulo-card-img">

                <div class="text-white mt-2 flex-grow-1">

                    <h6 class="modulo-card-title">{{ $titulo }}</h6>

                    @if ($descricao)

                        <p class="modulo-card-descricao small text-white-50 mb-1">{{ $descricao }}</p>

                    @endif

                    @if ($exibirStats)

                        @include('components.modulo._card-stats', ['resumo' => $resumo])

                    @endif

                </div>

                <button type="button" class="btn btn-sm btn-secondary modulo-btn-indisponivel w-100" disabled>

                    Indisponível no plano

                </button>

            </div>

        </div>

    @elseif ($bloqueadoPorLimite)

        <div class="card contact-card card-bg card-a modulo-card-limite h-100"

            wire:click="avisoLimiteAtingido"

            role="button"

            tabindex="0"

            wire:keydown.enter="avisoLimiteAtingido"

            aria-disabled="true">

            <span class="modulo-badge-limite">LIMITE ATINGIDO</span>

            <div class="card-body text-center d-flex flex-column modulo-card-body">

                <img src="{{ $modulo->imagem_url }}" alt="{{ $titulo }}"

                    class="modulo-card-img">

                <div class="text-white mt-2 flex-grow-1">

                    <h6 class="modulo-card-title">{{ $titulo }}</h6>

                    @if ($descricao)

                        <p class="modulo-card-descricao small text-white-50 mb-1">{{ $descricao }}</p>

                    @endif

                    @if ($exibirStats)

                        @include('components.modulo._card-stats', ['resumo' => $resumo])

                    @endif

                </div>

                <button type="button" class="btn btn-sm btn-secondary modulo-btn-indisponivel w-100" disabled>

                    Indisponível

                </button>

            </div>

        </div>

    @elseif ($clicavel)

        <a href="{{ route('consulta', $modulo->nome) }}" class="d-block h-100 text-decoration-none">

            <div class="card contact-card card-bg card-a h-100">

                <div class="card-body text-center modulo-card-body">

                    <img src="{{ $modulo->imagem_url }}" alt="{{ $titulo }}"

                        class="modulo-card-img">

                    <div class="text-white mt-2">

                        <h6 class="modulo-card-title">{{ $titulo }}</h6>

                        @if ($descricao)

                            <p class="modulo-card-descricao small text-white-50 mb-1">{{ $descricao }}</p>

                        @endif

                        @if ($exibirStats)

                            @include('components.modulo._card-stats', ['resumo' => $resumo])

                        @endif

                    </div>

                </div>

            </div>

        </a>

    @else

        <div class="card contact-card card-bg card-a h-100">

            <div class="card-body text-center modulo-card-body">

                <img src="{{ $modulo->imagem_url }}" alt="{{ $titulo }}"

                    class="modulo-card-img">

                <div class="text-white mt-2">

                    <h6 class="modulo-card-title">{{ $titulo }}</h6>

                    @if ($descricao)

                        <p class="modulo-card-descricao small text-white-50 mb-1">{{ $descricao }}</p>

                    @endif

                    @if ($exibirStats)

                        @include('components.modulo._card-stats', ['resumo' => $resumo])

                    @endif

                </div>

            </div>

        </div>

    @endif

</div>


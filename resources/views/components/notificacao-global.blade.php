@props(['notificacao'])



@php

    use App\Support\NotificacaoGlobalSessao;



    \App\Support\NotificacaoGlobalDepuracao::registrarComponente($notificacao ?? null);



    $exibirNotificacao = $notificacao && ! NotificacaoGlobalSessao::fechadaPeloUsuario();

@endphp



@if ($exibirNotificacao)

    <div class="col-12" wire:key="notificacao-global-painel" id="notificacao-global-painel">

        <div class="alert alert-{{ $notificacao->corAlerta() }} light-alert notificacao-global mb-3 alert-dismissible fade show"

            role="alert">

            <button type="button" class="btn-close" aria-label="Fechar"

                onclick="fecharNotificacaoGlobal(this)"></button>

            @if (filled($notificacao->titulo))

                <h5 class="alert-heading mb-2">{{ $notificacao->titulo }}</h5>

            @endif

            @if (filled($notificacao->conteudo))

                <div class="notificacao-global__conteudo mb-0">{!! nl2br(e($notificacao->conteudo)) !!}</div>

            @endif

        </div>

    </div>

    <script>

        window.fecharNotificacaoGlobal = window.fecharNotificacaoGlobal || function(botao) {

            const painel = botao.closest('#notificacao-global-painel');



            fetch(@json(route('notificacao-global.fechar')), {

                method: 'POST',

                headers: {

                    'X-CSRF-TOKEN': @json(csrf_token()),

                    'Accept': 'application/json',

                    'X-Requested-With': 'XMLHttpRequest',

                },

                credentials: 'same-origin',

            }).finally(function() {

                if (painel) {

                    painel.remove();

                }

            });

        };

    </script>

@endif


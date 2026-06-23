<!DOCTYPE html>
<html lang="PT-BR">

<head>
    <meta charset="utf-8">

    @yield('style')

    <link rel="manifest" href="{{ asset('storage/config/manifest.json') }}" />
    <!-- App favicon -->
    <x-marca.favicon />
    <!-- manifest meta -->
    <meta name="apple-mobile-web-app-capable" content="yes">

    <!-- Styles -->
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,500,700,800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/font-awesome/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/perfectscroll/perfect-scrollbar.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/pace/pace.css') }}" rel="stylesheet">

    <!-- Theme Styles -->
    <link href="{{ asset('assets/css/main.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">

    <style>
        .swal2-container {
            z-index: 11050 !important;
        }

        .modal-content {
            background-color: #181821;

        }

        .modal-content p,
        .modal-content label,
        .modal-content h3,
        .modal-content h5,
        .modal-content select {

            color: #fff;
        }

        .invalid {
            border-color: #ff715b;
            padding-right: calc(1.5em + 0.94rem);
            background-image: url(data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='%23FF715B' viewBox='-2 -2 7 7'%3e%3cpath stroke='%23FF715B' d='M0 0l3 3m0-3L0 3'/%3e%3ccircle r='.5'/%3e%3ccircle cx='3' r='.5'/%3e%3ccircle cy='3' r='.5'/%3e%3ccircle cx='3' cy='3' r='.5'/%3e%3c/svg%3E);
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.235rem) center;
            background-size: calc(0.75em + 0.47rem) calc(0.75em + 0.47rem);
        }

        .text-invalid {
            width: 100%;
            margin-top: 0.25rem;
            font-size: 80%;
            color: #ff715b;
        }

        .edit-avatar {
            position: absolute;
            right: 0;
            top: 8px;
            left: 71px;
        }

        .select2-container {

            display: block !important;
        }

        /* Estilo para o cursor ao passar o mouse sobre os dias com eventos */
        a.fc-event {
            cursor: pointer !important;
        }

        .desabilitado {
            color: #888;
            /* Define a cor do texto como cinza para simular desabilitado */
            background-color: #f5f5f5;
            /* Define uma cor de fundo mais clara para indicar desativado */
            pointer-events: none;
            /* Impede interações com o campo */
        }

        .ativado {
            color: #3b5de7 !important;
        }

        .texto-flutuante {
            width: 100% !important;
            left: 10% !important;
            align-items: center !important;
            text-align: center !important;
            top: 60% !important;
            position: fixed !important;
        }

        .font-flutuante {
            font-size: 30px !important;
        }

        @media (max-width: 868px) {
            .hide-on-mobile2 {
                display: none !important;
            }

            .texto-flutuante {
                width: 100% !important;
                left: 10px !important;
                align-items: center !important;
                text-align: center !important;
                top: 60% !important;
                position: fixed !important;
            }

            .font-flutuante {
                font-size: 30px !important;
            }

        }

        .esconder {
            position: absolute;
            left: -9999px;
        }

        .card-a {
            cursor: pointer;
            border: 1px solid #007bff;
            /* Cor da borda do card */
            box-shadow: 0px 0px 30px rgba(245, 244, 244, 0.1);
            /* Efeito de sombra */
            transition: box-shadow 0.3s ease;
            /* Transição suave da sombra */
        }

        .card-a:hover {
            box-shadow: 0px 0px 20px rgba(255, 255, 255, 0.3);
            /* Aumenta a sombra ao passar o mouse */
            transform: translateY(-5px);
            /* Eleva o card ao passar o mouse */
        }

        .card-a-header {
            background-color: transparent;
            border: 1px solid #007bff;
            /* Cor da borda do cabeçalho do card */
            padding: 1rem;
            text-align: center;

        }

        .ribbon {
            width: 130px;
            height: 130px;
            position: absolute;
            top: -10px;
            left: -10px;
            overflow: hidden;
        }

        .ribbon::before,
        .ribbon::after {
            position: absolute;
            content: "";
            z-index: -1;
            display: block;
            border: 7px solid #000;
            border-top-color: transparent;
            border-left-color: transparent;
        }

        .ribbon::before {
            top: 0px;
            right: 40px;
        }

        .ribbon::after {
            bottom: 40px;
            left: 0px;
        }

        .ribbon span {
            position: absolute;
            top: 30px;
            right: 0;
            transform: rotate(-45deg);
            width: 200px;
            background: #293E92;
            padding: 0px;
            color: #fff;
            text-align: center;
            font-size: 17px;
            text-transform: uppercase;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.12);
        }

        @keyframes ldio-x2uulkbinbj {
            0% {
                transform: translate(3.48px, 3.48px)
            }

            33.33% {
                transform: translate(177.48px, 3.48px)
            }

            66.66% {
                transform: translate(73.08px, 177.48px)
            }

            100% {
                transform: translate(3.48px, 3.48px)
            }
        }




        .ldio-x2uulkbinbj>div {
            transform: scale(0.8);
            transform-origin: 174px 174px;
        }

        .ldio-x2uulkbinbj>div>div {
            animation: ldio-x2uulkbinbj 1.9607843137254901s linear infinite;
            position: absolute;
            right: 40%;

        }

        .ldio-x2uulkbinbj>div>div div:nth-child(1) {
            width: 125.28px;
            height: 125.28px;
            border-radius: 50%;
            border: 20.88px solid #0cc5e9;
            background: #0044ff
        }

        .ldio-x2uulkbinbj>div>div div:nth-child(2) {
            width: 29.58px;
            height: 88.74px;
            transform: rotate(-45deg);
            background: #0cc5e9;
            border-radius: 0 0 13.92px 13.92px;
            position: absolute;
            top: 118.32px;
            left: 147.9px
        }

        .loadingio-spinner-magnify-nq4q5u6dq7r {
            width: 100%;
            height: 100%;
            position: fixed;
            top: 50%;
            /* Centralizado na vertical */
            left: 50%;
            /* Centralizado na horizontal */
            transform: translate(-50%, -50%);
            /* Centralizado na tela */
            z-index: 99999999;
            /* Define o z-index alto para garantir que fique na frente de tudo */
            backdrop-filter: blur(8px);
            /* Aplica um efeito de desfoque ao fundo */
            -webkit-backdrop-filter: blur(8px);
            /* Para navegadores baseados em WebKit */

        }

        .ldio-x2uulkbinbj {
            width: 100%;
            height: 100%;
            position: relative;
            transform: translateZ(0) scale(1);
            backface-visibility: hidden;
            transform-origin: 0 0;
        }

        .ldio-x2uulkbinbj div {
            box-sizing: content-box;
        }

        .maiusculo {
            text-transform: uppercase !important;
        }


        .btn-close{
            color: #fff !important;
        }

        /* [ldio] generated by https://loading.io */
    </style>

    @turnstileScripts()

</head>

<body>



    {{ $slot }}

    <div class="page-sidebar-overlay" aria-hidden="true"></div>


    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <x-livewire-alert::scripts />

    <script src="{{ asset('assets/plugins/jquery/jquery-3.4.1.min.js') }}"></script>
    <script src="https://unpkg.com/@popperjs/core@2"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    
    <script src="{{ asset('assets/js/feather-icons.js') }}"></script>
   
    <script src="{{ asset('assets/plugins/perfectscroll/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pace/pace.min.js') }}"></script>
    <script src="{{ asset('assets/js/main.min.js') }}"></script>

    <script src="{{ asset('assets/js/jquery.mask.js') }}"></script>

    @stack('scripts')


    <script>
        var myOffcanvas = document.getElementById('offcanvasBottom');

        if (myOffcanvas) {
            myOffcanvas.addEventListener('shown.bs.offcanvas', function() {
                $('#aa-backdrop').addClass('aa-backdrop');
            })
            myOffcanvas.addEventListener('hidden.bs.offcanvas', function() {
                $('#aa-backdrop').removeClass('aa-backdrop');
                Livewire.dispatch('limparOffCanvas')
            })
        }

        const arrayModal = [
            '#storeModal',
            '#updateModal',
            '#perfil',
            '#saldoModal',
            '#addSaldoModal',
            '#enviarCreditosModal',
            '#perfilModal',
            '#apiStoreModal',
            '#apiUpdateModal',
            '#dadosCadastroModal',
        ];

        function minimizarModal() {
            for (let hide of arrayModal) {
                $(hide).modal('hide');
            }
        }

        function copiarDadosClienteCadastro(idCampo) {
            const campo = document.getElementById(idCampo);
            if (!campo) {
                return;
            }

            const texto = campo.value || campo.textContent;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(texto);
                return;
            }

            campo.classList.remove('d-none');
            campo.select();
            document.execCommand('copy');
            campo.classList.add('d-none');
        }

        function copiarLinkClienteCadastro(link) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link);
                return;
            }

            const campo = document.createElement('textarea');
            campo.value = link;
            document.body.appendChild(campo);
            campo.select();
            document.execCommand('copy');
            document.body.removeChild(campo);
        }

        for (let limpar of arrayModal) {
            $(limpar).on('hidden.bs.modal', function(e) {
                Livewire.dispatch('limpar')
            });
        }

        const maskS = () => {
            var options = {
                onKeyPress: function(cpfcnpj, e, field, options) {
                    var masks = ['000.000.000-000', '00.000.000/0000-00'];
                    var mask = (cpfcnpj.length > 14) ? masks[1] : masks[0];
                    $('.cpf_cnpj').mask(mask, options);
                }
            };
            var SPMaskBehavior = function(val) {
                    return val.replace(/\D/g, '').length === 11 ? '(00) 00000-0000' : '(00) 0000-00009';
                },
                spOptions = {
                    onKeyPress: function(val, e, field, options) {
                        field.mask(SPMaskBehavior.apply({}, arguments), options);
                    }
                };
            $('.telefone').mask(SPMaskBehavior, spOptions);
            $('.cpf_cnpj').mask('000.000.000-00', options);
            $('.money').mask("00.000.000,00", {
                reverse: true
            });
            $('.decimal').mask("00000000000.00", {
                reverse: true
            });
            $('.decimal-nota').mask("00.00", {
                reverse: true
            });
            $('.cnpj').mask('00.000.000/0000-00');
            $('.cpf').mask('000.000.000-00');
            $('.cep').mask('00000-000');
            $('.cartao').mask('0000.0000.0000.0000');
            $('.numero').mask('0000');
        }

        maskS();

        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => {
                maskS();
            })
        })
    </script>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register("{{ asset('assets/serviceWorker.js') }}")
                .then(function(registration) {
                    // console.log('Service Worker registrado com sucesso:', registration);
                })
                .catch(function(error) {
                    console.error('Erro ao registrar o Service Worker:', error);
                });
        }
    </script>


</body>


</html>

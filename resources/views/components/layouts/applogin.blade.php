<!DOCTYPE html>
<html lang="PT-BR">


<head>


    @yield('style')


    <link rel="manifest" href="{{ asset('storage/config/manifest.json') }}" />
    <!-- App favicon -->
    <x-marca.favicon />
    <!-- Styles -->
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,500,700,800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/font-awesome/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/perfectscroll/perfect-scrollbar.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/pace/pace.css') }}" rel="stylesheet">


    <!-- Theme Styles -->
    <link href="{{ asset('assets/css/main.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">

    @if (app()->environment('production'))
        @turnstileScripts()
    @endif
    <style>
        .btn-close{
            color: #fff !important;
        }
        .modal-content {
            background-color: #181821;

        }

        .modal-content p,
        .modal-content label,
        .modal-content h3 {

            color: #fff;
        }
    </style>

</head>

<body class="login-page">


    {{ $slot }}


    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <x-livewire-alert::scripts />

    <script src="{{ asset('assets/plugins/jquery/jquery-3.4.1.min.js') }}"></script>
    <script src="https://unpkg.com/@popperjs/core@2"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script src="{{ asset('assets/plugins/perfectscroll/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pace/pace.min.js') }}"></script>
    <script src="{{ asset('assets/js/main.min.js') }}"></script>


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

    @stack('scripts')

</body>


</html>

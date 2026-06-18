<?php

namespace App\Providers;

use App\Support\EnsureConsultaPublicaCaBundle;
use App\Support\EnsureEstoquePlanos;
use App\Support\EnsureHistoricoTransferencias;
use App\Support\EnsureModuloLimites;
use App\Support\EnsureModuloPlano;
use App\Support\EnsurePedidoPlanoColunas;
use App\Support\EnsurePlanoLimiteConsultasDiario;
use App\Support\EstoquePlano;
use App\Support\LogoLocalizaVip;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('path.public', function () {
            if (is_dir(base_path('public_html'))) {
                return base_path('public_html');
            }

            return base_path('public');
        });

        if ($this->app->environment('production')) {
            config(['debugbar.enabled' => false]);
            config(['app.debug' => false]);

            if (class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
                config(['telescope.enabled' => false]);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        EnsureConsultaPublicaCaBundle::garantir();
        EnsureHistoricoTransferencias::garantir();
        EnsurePedidoPlanoColunas::garantir();
        EnsureEstoquePlanos::garantir();
        EnsureModuloLimites::garantir();
        EnsureModuloPlano::garantir();
        EnsurePlanoLimiteConsultasDiario::garantir();
        LogoLocalizaVip::garantir();

        $this->configurarProducao();
    }

    private function configurarProducao(): void
    {
        if (! $this->app->environment('production') && ! config('security.force_https')) {
            return;
        }

        @ini_set('expose_php', '0');

        if (config('security.force_https')) {
            URL::forceScheme('https');
        }

        if ($this->app->environment('production')) {
            if (config('session.secure') === null) {
                config(['session.secure' => true]);
            }

            config([
                'app.notificacao_global_debug' => false,
                'app.configuracao_debug' => false,
            ]);
        }
    }
}

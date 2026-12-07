<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Helpers\RouteHelper;
use App\Models\Usuario;
use App\Services\InstalacionesClienteService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Registrar helper para usar en Blade
        \Blade::directive('historyRoute', function ($expression) {
            return "<?php echo \\App\\Helpers\\RouteHelper::historyRoute({$expression}); ?>";
        });

        \Blade::directive('dashboardRoute', function () {
            return "<?php echo \\App\\Helpers\\RouteHelper::dashboardRoute(); ?>";
        });

        // Al dar de alta un cliente (o cambiarle el número), se le unen las instalaciones que
        // Soporte Técnico registró con ese número antes del alta. Si algo falla, el alta sigue.
        $unirInstalaciones = function (Usuario $cliente) {
            try {
                app(InstalacionesClienteService::class)->vincularEnEspera($cliente);
            } catch (\Throwable $e) {
                report($e);
            }
        };
        Usuario::created($unirInstalaciones);
        Usuario::updated(function (Usuario $cliente) use ($unirInstalaciones) {
            if ($cliente->wasChanged('numero_servicio')) {
                $unirInstalaciones($cliente);
            }
        });
    }
}

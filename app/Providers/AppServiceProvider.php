<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Pesos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Recepción trabaja con eventos y clientes; la plata y las reglas del salón son del dueño
        Gate::define('administrar', fn (User $usuario) => $usuario->esDuenio());

        Paginator::defaultView('vendor.pagination.paginas');

        Blade::directive('pesos', fn (string $importe) => "<?php echo e(\\App\\Support\\Pesos::mostrar($importe)); ?>");

        Validator::extend('pesos', fn ($atributo, $valor) => Pesos::leer($valor) !== null);
    }
}

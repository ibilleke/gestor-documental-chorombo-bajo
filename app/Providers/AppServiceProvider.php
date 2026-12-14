<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Solo resuelve permisos del catálogo (modulo.accion). Las habilidades de las Policies
        // devuelven null y siguen su curso, para no saltar las condiciones de cada registro.
        Gate::before(fn (User $usuario, string $habilidad) => str_contains($habilidad, '.')
            ? $usuario->tienePermiso($habilidad)
            : null);

        Password::defaults(fn () => Password::min(12)->letters()->numbers());
    }
}

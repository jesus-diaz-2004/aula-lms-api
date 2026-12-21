<?php

namespace App\Providers;

use App\Enums\TipoActividad;
use App\Models\Actividad;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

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
        // ! La documentación describe toda la API: fuera de local no se muestra a nadie.
        // * En local Scramble la abre sin preguntar a este gate.
        Gate::define('viewApiDocs', function (?Usuario $usuario) {
            return false;
        });

        // * Tareas y exámenes viven en la misma tabla: en /tareas/{tarea} un examen da 404.
        Route::bind('tarea', function (string $valor) {
            return Actividad::where('tipo', TipoActividad::Tarea)->findOrFail($valor);
        });

        // Lo mismo al revés: en /examenes/{examen} una tarea da 404.
        Route::bind('examen', function (string $valor) {
            return Actividad::where('tipo', TipoActividad::Examen)->findOrFail($valor);
        });
    }
}

<?php

namespace App\Providers;

use App\Enums\TipoActividad;
use App\Models\Actividad;
use App\Models\Usuario;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->limitarLogin();
    }

    /**
     * Bloquea el login por un rato después de varios intentos fallidos. Se usa
     * en la ruta con ->middleware('throttle:login').
     */
    private function limitarLogin(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $cuenta = $request->input('numero_cuenta');

            // Si mandan una lista en lugar de texto, no se puede usar en la clave.
            if (! is_scalar($cuenta)) {
                $cuenta = '';
            }

            // * Solo cuentan los fallidos: 401 es número de cuenta o NIP incorrectos.
            $soloFallidos = function ($respuesta) {
                return $respuesta->getStatusCode() === 401;
            };

            $bloqueado = function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Demasiados intentos fallidos. Espera un minuto y vuelve a intentarlo.',
                ], 429, $headers);
            };

            return [
                // Protege una cuenta: 5 fallos por minuto desde la misma IP.
                Limit::perMinute(5)
                    ->by('cuenta:'.$request->ip().':'.$cuenta)
                    ->after($soloFallidos)
                    ->response($bloqueado),
                // Frena a quien prueba muchas cuentas. Es más alto porque toda la
                // facultad puede salir a internet con la misma IP.
                Limit::perMinute(100)
                    ->by('ip:'.$request->ip())
                    ->after($soloFallidos)
                    ->response($bloqueado),
            ];
        });
    }
}

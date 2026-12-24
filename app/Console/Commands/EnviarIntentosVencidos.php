<?php

namespace App\Console\Commands;

use App\Enums\EstadoIntento;
use App\Models\IntentoExamen;
use App\Services\EnvioIntento;
use App\Services\RelojIntento;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Envía los exámenes a los que se les acabó el tiempo o que ya cerraron,
 * aunque el alumno haya perdido la conexión. Corre cada minuto.
 */
#[Signature('examenes:enviar-vencidos')]
#[Description('Envía los intentos de examen a los que ya se les acabó el tiempo')]
class EnviarIntentosVencidos extends Command
{
    public function handle(): int
    {
        $enviados = 0;

        // lazyById los trae por partes, para no cargar todos en memoria.
        $intentos = IntentoExamen::with('actividad')
            ->where('estado', EstadoIntento::EnCurso)
            ->lazyById();

        foreach ($intentos as $intento) {
            // Si uno falla, se anota el error y se sigue con los demás.
            try {
                if (now()->lessThan(RelojIntento::expiraEn($intento))) {
                    continue;
                }

                // Es null si el alumno lo envió justo antes.
                if (EnvioIntento::enviar($intento) !== null) {
                    $enviados++;
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        $this->info("Intentos enviados: {$enviados}");

        return self::SUCCESS;
    }
}

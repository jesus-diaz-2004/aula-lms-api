<?php

namespace App\Services;

use App\Enums\EstadoIntento;
use App\Models\Actividad;
use App\Models\IntentoExamen;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * La hora en que termina cada intento de examen. Se guarda en Redis para
 * no calcularla en cada petición mientras el alumno contesta.
 *
 * ! El tiempo lo cuenta el servidor: el alumno nunca manda la hora.
 */
class RelojIntento
{
    /**
     * Calcula cuándo termina el intento y lo guarda en Redis.
     */
    public static function fijar(IntentoExamen $intento): Carbon
    {
        $expiraEn = self::calcular($intento);

        // Redis lo borra solo cuando el intento ya terminó.
        Cache::put(self::clave($intento->id), $expiraEn->timestamp, $expiraEn);

        return $expiraEn;
    }

    /**
     * Cuándo termina el intento. Si Redis ya no lo tiene, lo vuelve a calcular.
     */
    public static function expiraEn(IntentoExamen $intento): Carbon
    {
        $timestamp = Cache::get(self::clave($intento->id));

        if ($timestamp === null) {
            return self::calcular($intento);
        }

        return Carbon::createFromTimestamp($timestamp, config('app.timezone'));
    }

    /**
     * Vuelve a fijar la hora de los intentos en curso de un examen. Se usa
     * cuando el docente cambia la fecha de cierre.
     */
    public static function actualizarDelExamen(Actividad $examen): void
    {
        $intentos = IntentoExamen::where('actividad_id', $examen->id)
            ->where('estado', EstadoIntento::EnCurso)
            ->get();

        foreach ($intentos as $intento) {
            self::fijar($intento);
        }
    }

    /**
     * Lo que pase primero: que se acabe la duración o que cierre el examen.
     */
    private static function calcular(IntentoExamen $intento): Carbon
    {
        $examen = $intento->actividad;

        $finDeLaDuracion = $intento->iniciado_en->copy()->addMinutes($examen->duracion_minutos);

        // * Quien empieza cerca del cierre tiene menos tiempo que la duración completa.
        if ($examen->fecha_limite->lessThan($finDeLaDuracion)) {
            return $examen->fecha_limite->copy();
        }

        return $finDeLaDuracion;
    }

    private static function clave(int $intentoId): string
    {
        return "intento:{$intentoId}:expira-en";
    }
}

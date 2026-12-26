<?php

namespace App\Services;

use App\Enums\EstadoIntento;
use App\Models\IntentoExamen;
use App\Models\Pregunta;
use App\Models\RespuestaExamen;
use Illuminate\Support\Facades\DB;

/**
 * Califica un intento de examen: compara las respuestas del alumno con las
 * correctas y suma los puntos.
 */
class CalificadorExamen
{
    /**
     * Califica el intento y guarda su puntaje. Si ya estaba calificado no lo
     * cambia, y si el alumno sigue contestando no lo califica.
     */
    public static function calificar(IntentoExamen $intento): IntentoExamen
    {
        return DB::transaction(function () use ($intento) {
            // lockForUpdate evita que el mismo intento se califique dos veces a la vez.
            $intentoActual = IntentoExamen::whereKey($intento->id)->lockForUpdate()->first();

            if ($intentoActual->estado !== EstadoIntento::Enviado) {
                return $intentoActual;
            }

            $preguntas = Pregunta::where('actividad_id', $intentoActual->actividad_id)->get();
            $documento = RespuestaExamen::where('intento_id', $intentoActual->id)->first();
            $puntaje = 0;

            // Sin documento de respuestas, el alumno no contestó nada y saca 0.
            if ($documento !== null) {
                $revisadas = self::revisar($preguntas, $documento->respuestas);
                $puntaje = self::sumar($revisadas);

                $documento->respuestas = $revisadas;
                $documento->save();
            }

            $intentoActual->puntaje_automatico = $puntaje;
            $intentoActual->puntaje_total = $puntaje;
            $intentoActual->estado = EstadoIntento::Calificado;
            $intentoActual->save();

            return $intentoActual;
        });
    }

    /**
     * Pone a cada respuesta sus puntos: todos los de la pregunta si es
     * correcta, o 0 si no. Las preguntas sin contestar no aparecen.
     *
     * @param  iterable  $preguntas  Las preguntas del examen.
     * @param  array  $respuestas  Cada una con 'pregunta_id' y 'respuesta'.
     */
    public static function revisar(iterable $preguntas, array $respuestas): array
    {
        // Las preguntas por id, para buscarlas rápido.
        $porId = [];

        foreach ($preguntas as $pregunta) {
            $porId[$pregunta->id] = $pregunta;
        }

        $revisadas = [];

        foreach ($respuestas as $respuesta) {
            $puntos = 0;

            if (isset($porId[$respuesta['pregunta_id']])) {
                $pregunta = $porId[$respuesta['pregunta_id']];

                // ! Con === y no ==: para PHP, true == "cualquier texto" es verdadero.
                if ($respuesta['respuesta'] === $pregunta->respuesta_correcta) {
                    $puntos = $pregunta->puntos;
                }
            }

            $respuesta['puntos_obtenidos'] = $puntos;
            $respuesta['revisada'] = true;
            $revisadas[] = $respuesta;
        }

        return $revisadas;
    }

    /**
     * Suma los puntos obtenidos en las respuestas ya revisadas.
     */
    public static function sumar(array $revisadas): float
    {
        $centesimas = 0;

        // * Se suma en centésimas porque con decimales 0.1 + 0.2 no da exactamente 0.3.
        foreach ($revisadas as $respuesta) {
            $centesimas = $centesimas + (int) round($respuesta['puntos_obtenidos'] * 100);
        }

        return $centesimas / 100;
    }
}

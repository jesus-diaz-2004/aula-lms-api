<?php

namespace App\Services;

use App\Enums\EstadoCalificacion;
use App\Enums\EstadoIntento;
use App\Models\Calificacion;
use App\Models\IntentoExamen;
use App\Models\Pregunta;
use App\Models\RespuestaExamen;
use Illuminate\Support\Facades\DB;

/**
 * Califica un intento de examen: compara las respuestas del alumno con las
 * correctas, suma los puntos y guarda la calificación del alumno.
 */
class CalificadorExamen
{
    /**
     * Califica el intento, guarda su puntaje y actualiza la calificación del
     * alumno. Si ya estaba calificado no cambia nada, y si el alumno sigue
     * contestando no lo califica.
     */
    public static function calificar(IntentoExamen $intento): IntentoExamen
    {
        return DB::transaction(function () use ($intento) {
            // lockForUpdate evita calificar dos intentos del mismo alumno a la vez:
            // así siempre se compara con el puntaje de todos los demás.
            $intentos = IntentoExamen::where('actividad_id', $intento->actividad_id)
                ->where('alumno_id', $intento->alumno_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $intentoActual = $intentos->find($intento->id);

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

            self::guardarCalificacion($intentoActual, self::mejorPuntaje($intentos));

            return $intentoActual;
        });
    }

    /**
     * El puntaje más alto entre los intentos que ya están calificados.
     */
    public static function mejorPuntaje(iterable $intentos): float
    {
        $mejor = 0;

        foreach ($intentos as $intento) {
            if ($intento->estado !== EstadoIntento::Calificado) {
                continue;
            }

            if ((float) $intento->puntaje_total > $mejor) {
                $mejor = (float) $intento->puntaje_total;
            }
        }

        return $mejor;
    }

    /**
     * Crea la calificación del alumno en el examen, o le cambia el puntaje si ya
     * la tenía.
     */
    private static function guardarCalificacion(IntentoExamen $intento, float $puntaje): void
    {
        $calificacion = Calificacion::where('actividad_id', $intento->actividad_id)
            ->where('alumno_id', $intento->alumno_id)
            ->lockForUpdate()
            ->first();

        if ($calificacion !== null) {
            // ! La calificación que puso el docente a mano no se cambia.
            if ($calificacion->calificada_por !== null) {
                return;
            }

            // * El estado no se toca: el docente pudo publicarla u ocultarla.
            $calificacion->puntaje = $puntaje;
            $calificacion->save();

            return;
        }

        $calificacion = new Calificacion;
        $calificacion->actividad_id = $intento->actividad_id;
        $calificacion->alumno_id = $intento->alumno_id;
        $calificacion->puntaje = $puntaje;

        // Si el examen no muestra el resultado al terminar, se queda como borrador.
        if ($intento->actividad->resultado_inmediato) {
            $calificacion->estado = EstadoCalificacion::Publicada;
            $calificacion->publicada_en = now();
        }

        $calificacion->save();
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

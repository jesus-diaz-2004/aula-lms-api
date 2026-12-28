<?php

namespace App\Services;

use App\Enums\EstadoCalificacion;

/**
 * Calcula la calificación de un alumno por rubro y del curso, de 0 a 10.
 *
 * * Los cálculos usan todos los decimales. Solo se corta a dos al mostrar el
 * resultado, con truncar().
 */
class CalculadoraCalificaciones
{
    public const ESCALA = 10;

    /**
     * Calificación de un rubro: puntos obtenidos / puntos máximos * 10.
     *
     * Los puntos son la suma de las actividades con calificación publicada.
     * Devuelve null si no hay ninguna, para no confundir "sin calificaciones
     * aún" con un 0.
     */
    public static function rubro(float $puntosObtenidos, float $puntosMaximos): ?float
    {
        if ($puntosMaximos <= 0) {
            return null;
        }

        return $puntosObtenidos / $puntosMaximos * self::ESCALA;
    }

    /**
     * Calificación del curso: cada rubro cuenta según su porcentaje.
     *
     * Los rubros sin calificación (null) no cuentan: el resultado se calcula
     * solo sobre los porcentajes de los que ya tienen. Devuelve null si ninguno
     * tiene.
     *
     * @param  array  $rubros  Cada uno con 'porcentaje' y 'calificacion' (sin truncar).
     */
    public static function curso(array $rubros): ?float
    {
        $suma = 0;
        $porcentajeEvaluado = 0;

        foreach ($rubros as $rubro) {
            if ($rubro['calificacion'] === null) {
                continue;
            }

            $suma = $suma + $rubro['porcentaje'] * $rubro['calificacion'];
            $porcentajeEvaluado = $porcentajeEvaluado + $rubro['porcentaje'];
        }

        if ($porcentajeEvaluado === 0) {
            return null;
        }

        return $suma / $porcentajeEvaluado;
    }

    /**
     * Dice si la calificación del curso ya es final: todos los rubros tienen
     * calificación. Si falta alguno, es parcial.
     *
     * @param  array  $rubros  Los mismos que recibe curso().
     */
    public static function esFinal(array $rubros): bool
    {
        if (count($rubros) === 0) {
            return false;
        }

        foreach ($rubros as $rubro) {
            if ($rubro['calificacion'] === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Calificación del curso, tipo (parcial o final) y calificación por rubro de
     * un alumno, ya cortadas a dos decimales.
     *
     * * La usan el alumno y el docente, para que los dos vean lo mismo.
     *
     * @param  iterable  $rubros  Los rubros del curso.
     * @param  iterable  $actividades  Las actividades publicadas del curso.
     * @param  array  $calificaciones  Las del alumno, buscables por el id de la actividad.
     */
    public static function resumen(iterable $rubros, iterable $actividades, array $calificaciones): array
    {
        // Suma de puntos de cada rubro, buscable por el id del rubro.
        $obtenidos = [];
        $maximos = [];

        foreach ($actividades as $actividad) {
            if (! isset($calificaciones[$actividad->id])) {
                continue;
            }

            $calificacion = $calificaciones[$actividad->id];

            // ! Un borrador nunca cuenta.
            if ($calificacion->estado !== EstadoCalificacion::Publicada) {
                continue;
            }

            $rubroId = $actividad->rubro_id;

            if (! isset($maximos[$rubroId])) {
                $obtenidos[$rubroId] = 0;
                $maximos[$rubroId] = 0;
            }

            $obtenidos[$rubroId] = $obtenidos[$rubroId] + (float) $calificacion->puntaje;
            $maximos[$rubroId] = $maximos[$rubroId] + (float) $actividad->puntaje_maximo;
        }

        $listaRubros = [];
        $paraCalcular = [];

        foreach ($rubros as $rubro) {
            $calificacionRubro = null;

            if (isset($maximos[$rubro->id])) {
                $calificacionRubro = self::rubro($obtenidos[$rubro->id], $maximos[$rubro->id]);
            }

            // * El curso se calcula con todos los decimales; solo se muestran dos.
            $paraCalcular[] = [
                'porcentaje' => $rubro->porcentaje,
                'calificacion' => $calificacionRubro,
            ];

            $listaRubros[] = [
                /** @var int */
                'id' => $rubro->id,
                'nombre' => $rubro->nombre,
                /** @var int */
                'porcentaje' => $rubro->porcentaje,
                'calificacion' => self::truncar($calificacionRubro),
            ];
        }

        $tipo = 'parcial';

        if (self::esFinal($paraCalcular)) {
            $tipo = 'final';
        }

        return [
            'calificacion' => self::truncar(self::curso($paraCalcular)),
            /** @var 'parcial'|'final' */
            'tipo' => $tipo,
            'rubros' => $listaRubros,
        ];
    }

    /**
     * Corta la calificación a dos decimales, sin redondear (7.339 queda 7.33).
     */
    public static function truncar(?float $calificacion): ?float
    {
        if ($calificacion === null) {
            return null;
        }

        // * La computadora a veces guarda 6.75 como 6.7499999999. Este round
        // quita ese error; sin él, se mostraría 6.74.
        $centesimas = round($calificacion * 100, 8);

        return floor($centesimas) / 100;
    }
}

<?php

namespace App\Services;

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

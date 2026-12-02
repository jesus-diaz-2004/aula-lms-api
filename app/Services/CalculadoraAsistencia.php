<?php

namespace App\Services;

/**
 * Calcula el porcentaje de asistencia de los alumnos de un curso.
 *
 * * Regla: (presentes + retardos) / (total de sesiones - justificadas) * 100.
 * El retardo cuenta como asistencia y la falta justificada no cuenta ni a
 * favor ni en contra: se quita del total.
 */
class CalculadoraAsistencia
{
    // El porcentaje se entrega con un decimal (ej. 87.5).
    public const DECIMALES = 1;

    /**
     * Porcentaje de asistencia de un alumno.
     *
     * Devuelve null cuando no hay sesiones que contar (no ha tenido clases o
     * todas sus faltas son justificadas), para no inventar un 0 % o un 100 %.
     */
    public static function porcentaje(int $presentes, int $retardos, int $ausentes, int $justificadas): ?float
    {
        $totalSesiones = $presentes + $retardos + $ausentes + $justificadas;
        $sesionesQueCuentan = $totalSesiones - $justificadas;

        if ($sesionesQueCuentan === 0) {
            return null;
        }

        $asistencias = $presentes + $retardos;

        return round($asistencias / $sesionesQueCuentan * 100, self::DECIMALES);
    }

    /**
     * Promedio de los porcentajes de un grupo.
     *
     * Ignora a los alumnos sin porcentaje (null). Devuelve null si nadie tiene.
     *
     * @param  array<int, float|null>  $porcentajes
     */
    public static function promedio(array $porcentajes): ?float
    {
        $suma = 0;
        $cantidad = 0;

        foreach ($porcentajes as $porcentaje) {
            if ($porcentaje === null) {
                continue;
            }

            $suma = $suma + $porcentaje;
            $cantidad++;
        }

        if ($cantidad === 0) {
            return null;
        }

        return round($suma / $cantidad, self::DECIMALES);
    }
}

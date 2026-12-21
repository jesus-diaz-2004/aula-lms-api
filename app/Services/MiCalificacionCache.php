<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * La caché de "Mi calificación": guarda el resultado de cada alumno en un
 * curso y la borra cuando algo cambia, para que el cambio se vea de inmediato.
 */
class MiCalificacionCache
{
    /**
     * Nombre con el que se guarda la calificación de un alumno en un curso.
     */
    public static function clave(int $cursoId, int $alumnoId): string
    {
        $version = Cache::get(self::claveVersion($cursoId), 0);

        return "mi-calificacion:curso:{$cursoId}:v{$version}:alumno:{$alumnoId}";
    }

    /**
     * Deja sin usar lo guardado de todos los alumnos de un curso.
     */
    public static function olvidarCurso(int $cursoId): void
    {
        // Lo viejo ya no se lee y Redis lo borra cuando vence.
        Cache::increment(self::claveVersion($cursoId));
    }

    // * Subir este número deja sin usar la caché de todo el curso a la vez.
    private static function claveVersion(int $cursoId): string
    {
        return "mi-calificacion:curso:{$cursoId}:version";
    }
}

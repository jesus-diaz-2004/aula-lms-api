<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * La caché del contenido de un curso: guarda sus secciones y materiales y la
 * borra cuando algo cambia, para que el cambio se vea de inmediato.
 */
class ContenidoCursoCache
{
    /**
     * Nombre con el que se guarda el contenido de un curso.
     *
     * Cada curso tiene dos versiones: la completa (docente y administrador,
     * con borradores) y la de solo publicados (alumnos).
     */
    public static function clave(int $cursoId, bool $soloPublicados): string
    {
        $version = 'completo';

        if ($soloPublicados) {
            $version = 'publicado';
        }

        return "contenido-curso:{$cursoId}:{$version}";
    }

    /**
     * Borra las dos versiones del contenido de un curso.
     */
    public static function olvidar(int $cursoId): void
    {
        Cache::forget(self::clave($cursoId, false));
        Cache::forget(self::clave($cursoId, true));
    }
}

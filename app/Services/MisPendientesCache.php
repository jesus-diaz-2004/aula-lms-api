<?php

namespace App\Services;

use App\Models\GrupoAlumno;
use Illuminate\Support\Facades\Cache;

/**
 * La caché de "Mis pendientes": guarda las tareas y los exámenes sin
 * entregar de cada alumno y la borra cuando algo cambia, para que el cambio se vea de inmediato.
 */
class MisPendientesCache
{
    // * Subir este número deja sin usar la caché de todos a la vez.
    private const CLAVE_VERSION = 'mis-pendientes:version';

    /**
     * Nombre con el que se guardan los pendientes de un alumno.
     */
    public static function clave(int $alumnoId): string
    {
        $versionTodos = Cache::get(self::CLAVE_VERSION, 0);
        $versionAlumno = Cache::get(self::claveVersionAlumno($alumnoId), 0);

        return "mis-pendientes:v{$versionTodos}:alumno:{$alumnoId}:v{$versionAlumno}";
    }

    /**
     * Deja sin usar lo guardado de un alumno. Se usa cuando entrega o retira
     * una tarea, empieza o envía un examen, lo califican, o entra o sale de un grupo.
     */
    public static function olvidar(int $alumnoId): void
    {
        // Lo viejo ya no se lee y Redis lo borra cuando vence.
        Cache::increment(self::claveVersionAlumno($alumnoId));
    }

    /**
     * Deja sin usar lo guardado de los alumnos activos de un grupo. Se usa
     * cuando cambia una tarea o un examen de uno de sus cursos.
     */
    public static function olvidarAlumnosDelGrupo(int $grupoId): void
    {
        $alumnoIds = GrupoAlumno::activos()
            ->where('grupo_id', $grupoId)
            ->pluck('alumno_id');

        foreach ($alumnoIds as $alumnoId) {
            self::olvidar($alumnoId);
        }
    }

    /**
     * Deja sin usar lo guardado de todos. Se usa cuando cambia el nombre de
     * una materia, que puede salir en los pendientes de muchos alumnos.
     */
    public static function olvidarTodo(): void
    {
        Cache::increment(self::CLAVE_VERSION);
    }

    private static function claveVersionAlumno(int $alumnoId): string
    {
        return "mis-pendientes:alumno:{$alumnoId}:version";
    }
}

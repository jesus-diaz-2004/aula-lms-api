<?php

namespace App\Observers;

use App\Models\Actividad;
use App\Models\Materia;
use App\Services\MisPendientesCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Borra la caché de "Mis pendientes" de quien corresponde. Lo usan Actividad,
 * Entrega, IntentoExamen, Calificacion, GrupoAlumno y Materia.
 *
 * Espera a que el cambio quede guardado de verdad en la base de datos.
 */
class MisPendientesObserver implements ShouldHandleEventsAfterCommit
{
    // ! Las actualizaciones masivas (where()->update()) no pasan por aquí:
    // quien las haga debe borrar la caché a mano.

    public function saved(Model $modelo): void
    {
        $this->olvidar($modelo);
    }

    public function deleted(Model $modelo): void
    {
        $this->olvidar($modelo);
    }

    private function olvidar(Model $modelo): void
    {
        // Una tarea o un examen lo ve todo el grupo.
        if ($modelo instanceof Actividad) {
            MisPendientesCache::olvidarAlumnosDelGrupo($modelo->curso->grupo_id);

            return;
        }

        // El nombre de la materia sale en cada pendiente.
        if ($modelo instanceof Materia) {
            MisPendientesCache::olvidarTodo();

            return;
        }

        // La entrega, el intento, la calificación y la pertenencia al grupo son de un solo alumno.
        MisPendientesCache::olvidar($modelo->alumno_id);
    }
}

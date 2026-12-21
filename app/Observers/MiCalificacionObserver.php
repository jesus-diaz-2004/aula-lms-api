<?php

namespace App\Observers;

use App\Models\Calificacion;
use App\Services\MiCalificacionCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Borra la caché de "Mi calificación" cuando se guarda o se borra una
 * calificación, una actividad o un rubro del curso.
 *
 * Espera a que el cambio quede guardado de verdad en la base de datos.
 */
class MiCalificacionObserver implements ShouldHandleEventsAfterCommit
{
    // ! Las actualizaciones masivas (where()->update()) no pasan por aquí:
    // quien las haga debe llamar a MiCalificacionCache::olvidarCurso() a mano.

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
        // La calificación no guarda su curso: se toma de su actividad.
        if ($modelo instanceof Calificacion) {
            MiCalificacionCache::olvidarCurso($modelo->actividad->curso_id);

            return;
        }

        MiCalificacionCache::olvidarCurso((int) $modelo->curso_id);
    }
}

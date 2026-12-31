<?php

namespace App\Observers;

use App\Services\ContenidoCursoCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Borra la caché del contenido del curso cada vez que se guarda o se borra
 * una sección, un material o una actividad.
 */
class ContenidoCursoObserver
{
    // ! Las actualizaciones masivas (where()->update()) no pasan por aquí:
    // quien las haga debe llamar a ContenidoCursoCache::olvidar() a mano.

    public function saved(Model $modelo): void
    {
        ContenidoCursoCache::olvidar((int) $modelo->curso_id);
    }

    public function deleted(Model $modelo): void
    {
        ContenidoCursoCache::olvidar((int) $modelo->curso_id);
    }
}

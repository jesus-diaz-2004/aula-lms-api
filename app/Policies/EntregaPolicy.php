<?php

namespace App\Policies;

use App\Models\Entrega;
use App\Models\Usuario;

class EntregaPolicy
{
    /**
     * Quién puede descargar los archivos de una entrega: el docente del curso
     * y el alumno que la hizo, mientras siga activo en el grupo.
     */
    public function descargarArchivos(Usuario $actor, Entrega $entrega): bool
    {
        $curso = $entrega->actividad->curso;

        if ($actor->can('verEntregas', $curso)) {
            return true;
        }

        return $entrega->alumno_id === $actor->id && $actor->can('entregarTareas', $curso);
    }
}

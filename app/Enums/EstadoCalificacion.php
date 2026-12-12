<?php

namespace App\Enums;

/**
 * Si el alumno ya puede ver su calificación. Si se agrega uno, también hay que
 * crear una migración que actualice la columna calificaciones.estado.
 */
enum EstadoCalificacion: string
{
    case Borrador = 'borrador';
    case Publicada = 'publicada';
}

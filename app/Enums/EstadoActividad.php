<?php

namespace App\Enums;

/**
 * En qué punto está una actividad. Solo los alumnos ven las publicadas. Si se
 * agrega uno, también hay que crear una migración que actualice la columna
 * actividades.estado.
 */
enum EstadoActividad: string
{
    case Borrador = 'borrador';
    // Tiene fecha de publicación y el programador la publica sola.
    case Programada = 'programada';
    case Publicada = 'publicada';
}

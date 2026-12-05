<?php

namespace App\Enums;

/**
 * Qué clase de actividad es. Si se agrega uno, también hay que crear una
 * migración que actualice la columna actividades.tipo.
 */
enum TipoActividad: string
{
    case Tarea = 'tarea';
    case Examen = 'examen';
}

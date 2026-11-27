<?php

namespace App\Enums;

/**
 * Cómo llegó un alumno a una sesión de clase. Si se agrega uno, también hay
 * que crear una migración que actualice la columna asistencias.estado.
 */
enum EstadoAsistencia: string
{
    case Presente = 'presente';
    case Ausente = 'ausente';
    case Retardo = 'retardo';
    case Justificado = 'justificado';
}

<?php

namespace App\Enums;

/**
 * Cómo quedó la entrega de un alumno. "Pendiente" (no hay entrega) y
 * "calificada" no se guardan aquí. Si se agrega uno, también hay que crear
 * una migración que actualice la columna entregas.estado.
 */
enum EstadoEntrega: string
{
    case Entregada = 'entregada';
    case Tardia = 'tardia';
}

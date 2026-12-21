<?php

namespace App\Enums;

/**
 * Qué clase de pregunta es. Las dos se califican solas.
 */
enum TipoPregunta: string
{
    case OpcionMultiple = 'opcion_multiple';
    case VerdaderoFalso = 'verdadero_falso';
}

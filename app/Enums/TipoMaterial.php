<?php

namespace App\Enums;

/**
 * Qué clase de material es.
 */
enum TipoMaterial: string
{
    case Texto = 'texto';
    case Enlace = 'enlace';
    case Archivo = 'archivo';
}

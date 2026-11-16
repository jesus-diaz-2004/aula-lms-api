<?php

namespace App\Enums;

/**
 * Qué clase de material es. HU-19 agrega el tipo archivo.
 */
enum TipoMaterial: string
{
    case Texto = 'texto';
    case Enlace = 'enlace';
}

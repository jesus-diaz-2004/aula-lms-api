<?php

namespace App\Enums;

/**
 * Si los alumnos ya pueden ver un material. Publicar y ocultar es HU-20.
 */
enum EstadoMaterial: string
{
    case Borrador = 'borrador';
    case Publicado = 'publicado';
}

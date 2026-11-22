<?php

namespace App\Enums;

/**
 * Si los alumnos ya pueden ver un material. Se cambia con PATCH /api/materiales/{id}/estado.
 */
enum EstadoMaterial: string
{
    case Borrador = 'borrador';
    case Publicado = 'publicado';
}

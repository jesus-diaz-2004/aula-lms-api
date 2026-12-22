<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Las respuestas de un intento de examen (un documento por intento).
 *
 * respuestas es una lista; cada elemento lleva pregunta_id, respuesta,
 * puntos_obtenidos, revisada y comentario. Los puntos, revisada y el comentario
 * se llenan al calificar (HU-40 y HU-50).
 */
#[Fillable(['intento_id', 'respuestas'])]
class RespuestaExamen extends Model
{
    // ! Vive en MongoDB: no hay llave foránea hacia intentos_examen (que está en PostgreSQL).
    protected $connection = 'mongodb';

    protected $table = 'respuestas_examen';

    // Un intento nuevo empieza sin respuestas.
    protected $attributes = [
        'respuestas' => [],
    ];

    /**
     * El intento de estas respuestas. Está en PostgreSQL, por eso se busca a mano.
     */
    public function intento(): ?IntentoExamen
    {
        return IntentoExamen::find($this->intento_id);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // ! Los números solo se convierten al leer. Al guardar, intento_id debe ir
        // ya como número: si se guarda como texto, no se encuentra al buscar.
        // * respuestas no va aquí: Mongo ya guarda y devuelve listas tal cual.
        return [
            'intento_id' => 'integer',
        ];
    }
}

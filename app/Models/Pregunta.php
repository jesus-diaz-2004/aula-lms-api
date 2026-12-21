<?php

namespace App\Models;

use App\Enums\TipoPregunta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Una pregunta de un examen.
 *
 * opciones es una lista con el id y el texto de cada una; en las de verdadero o
 * falso va vacía. respuesta_correcta es el id de la opción correcta, o bien
 * true o false.
 *
 * ! respuesta_correcta nunca se le manda al alumno mientras presenta el examen.
 */
#[Fillable(['actividad_id', 'orden', 'tipo', 'enunciado', 'opciones', 'respuesta_correcta', 'puntos'])]
class Pregunta extends Model
{
    // ! Vive en MongoDB: no hay llave foránea hacia actividades (que está en PostgreSQL).
    protected $connection = 'mongodb';

    protected $table = 'preguntas';

    /**
     * El examen de la pregunta. Está en PostgreSQL, por eso se busca a mano.
     */
    public function examen(): ?Actividad
    {
        return Actividad::find($this->actividad_id);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // ! Los números solo se convierten al leer. Al guardar hay que mandarlos ya
        // como número: si actividad_id se guarda como texto, no se encuentra al buscar.
        // * opciones no va aquí: Mongo ya guarda y devuelve listas tal cual.
        return [
            'actividad_id' => 'integer',
            'orden' => 'integer',
            'tipo' => TipoPregunta::class,
            'puntos' => 'float',
        ];
    }
}

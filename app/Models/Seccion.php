<?php

namespace App\Models;

use App\Observers\ContenidoCursoObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Una sección (unidad o tema) del contenido de un curso.
 */
#[ObservedBy(ContenidoCursoObserver::class)]
#[Fillable(['curso_id', 'titulo', 'descripcion', 'orden'])]
class Seccion extends Model
{
    // ! Vive en MongoDB: no hay llave foránea hacia cursos (que está en PostgreSQL).
    protected $connection = 'mongodb';

    protected $table = 'secciones';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Mongo guarda lo que le mandes; así curso_id y orden siempre son números.
        return [
            'curso_id' => 'integer',
            'orden' => 'integer',
        ];
    }
}

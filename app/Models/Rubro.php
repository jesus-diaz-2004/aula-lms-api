<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un rubro de evaluación de un curso (por ejemplo "Tareas 30%").
 * Los rubros de un curso deben sumar 100% para poder publicar actividades.
 */
#[Fillable(['curso_id', 'nombre', 'porcentaje'])]
class Rubro extends Model
{
    protected $table = 'rubros';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'porcentaje' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}

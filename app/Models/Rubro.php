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

    /**
     * Dice si el rubro ya tiene tareas o exámenes. Un rubro así no se puede
     * eliminar ni reemplazar al copiar rubros de otro curso.
     */
    public function tieneActividades(): bool
    {
        // TODO: HU-26 revisar si el rubro tiene tareas.
        // TODO: HU-38 revisar si el rubro tiene exámenes.
        return false;
    }
}

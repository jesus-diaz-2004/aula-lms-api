<?php

namespace App\Models;

use App\Observers\MiCalificacionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un rubro de evaluación de un curso (por ejemplo "Tareas 30%").
 * Los rubros de un curso deben sumar 100% para poder publicar actividades.
 */
#[ObservedBy(MiCalificacionObserver::class)]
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
     * Tareas y exámenes que se califican con este rubro.
     *
     * @return HasMany<Actividad, $this>
     */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }

    /**
     * Dice si el rubro ya tiene tareas o exámenes. Un rubro así no se puede
     * eliminar ni reemplazar al copiar rubros de otro curso.
     */
    public function tieneActividades(): bool
    {
        // * Tareas y exámenes viven en la misma tabla, así que esto cubre los dos.
        return $this->actividades()->exists();
    }
}

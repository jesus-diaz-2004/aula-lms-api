<?php

namespace App\Models;

use App\Observers\CursoObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una materia impartida a un grupo. Sus alumnos son los alumnos activos del grupo.
 */
#[ObservedBy(CursoObserver::class)]
#[Fillable(['materia_id', 'grupo_id', 'docente_id'])]
class Curso extends Model
{
    protected $table = 'cursos';

    /**
     * @return BelongsTo<Materia, $this>
     */
    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    /**
     * @return BelongsTo<Grupo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'docente_id');
    }

    /**
     * @return HasMany<SesionClase, $this>
     */
    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionClase::class);
    }

    /**
     * @return HasMany<Rubro, $this>
     */
    public function rubros(): HasMany
    {
        return $this->hasMany(Rubro::class);
    }

    /**
     * Suma de los porcentajes de los rubros del curso. Para publicar una
     * tarea tiene que dar exactamente 100.
     */
    public function sumaPorcentajes(): int
    {
        return (int) $this->rubros()->sum('porcentaje');
    }

    /**
     * Tareas y exámenes del curso.
     *
     * @return HasMany<Actividad, $this>
     */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }
}

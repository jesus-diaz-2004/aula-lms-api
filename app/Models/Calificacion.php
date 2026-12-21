<?php

namespace App\Models;

use App\Enums\EstadoCalificacion;
use App\Observers\MiCalificacionObserver;
use App\Observers\MisPendientesObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La calificación de un alumno en una tarea o un examen.
 *
 * ! El alumno solo puede ver las publicadas, nunca un borrador.
 */
#[ObservedBy([MiCalificacionObserver::class, MisPendientesObserver::class])]
#[Fillable([
    'actividad_id',
    'alumno_id',
    'entrega_id',
    'puntaje',
    'comentarios',
    'estado',
    'publicada_en',
    'calificada_por',
])]
class Calificacion extends Model
{
    protected $table = 'calificaciones';

    // Igual que el valor por defecto de la columna.
    protected $attributes = [
        'estado' => 'borrador',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'puntaje' => 'decimal:2',
            'estado' => EstadoCalificacion::class,
            'publicada_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Actividad, $this>
     */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'alumno_id');
    }

    /**
     * La entrega que se calificó. Es null si el alumno no entregó.
     *
     * @return BelongsTo<Entrega, $this>
     */
    public function entrega(): BelongsTo
    {
        return $this->belongsTo(Entrega::class);
    }

    /**
     * El docente que calificó. Es null si la puso el sistema.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'calificada_por');
    }
}

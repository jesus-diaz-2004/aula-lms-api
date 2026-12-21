<?php

namespace App\Models;

use App\Enums\EstadoIntento;
use App\Observers\MisPendientesObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un intento de un alumno en un examen.
 */
#[ObservedBy(MisPendientesObserver::class)]
#[Fillable([
    'actividad_id',
    'alumno_id',
    'numero',
    'iniciado_en',
    'enviado_en',
    'puntaje_automatico',
    'puntaje_total',
    'estado',
])]
class IntentoExamen extends Model
{
    protected $table = 'intentos_examen';

    // Igual que los valores por defecto de las columnas.
    protected $attributes = [
        'numero' => 1,
        'estado' => 'en_curso',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'iniciado_en' => 'datetime',
            'enviado_en' => 'datetime',
            'puntaje_automatico' => 'decimal:2',
            'puntaje_total' => 'decimal:2',
            'estado' => EstadoIntento::class,
        ];
    }

    /**
     * El examen que se presentó.
     *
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
}

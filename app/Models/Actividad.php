<?php

namespace App\Models;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\TipoActividad;
use App\Observers\ContenidoCursoObserver;
use App\Observers\MiCalificacionObserver;
use App\Observers\MisPendientesObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una tarea o un examen de un curso, calificado con uno de sus rubros.
 */
#[ObservedBy([ContenidoCursoObserver::class, MiCalificacionObserver::class, MisPendientesObserver::class])]
#[Fillable([
    'curso_id',
    'rubro_id',
    'seccion_id',
    'tipo',
    'titulo',
    'instrucciones',
    'puntaje_maximo',
    'publicar_en',
    'abre_en',
    'fecha_limite',
    'acepta_tardias',
    'duracion_minutos',
    'intentos_maximos',
    'mostrar_respuestas',
    'resultado_inmediato',
    'estado',
])]
class Actividad extends Model
{
    protected $table = 'actividades';

    // Igual que los valores por defecto de las columnas.
    protected $attributes = [
        'estado' => 'borrador',
        'acepta_tardias' => false,
        'mostrar_respuestas' => false,
        'resultado_inmediato' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoActividad::class,
            'estado' => EstadoActividad::class,
            'puntaje_maximo' => 'decimal:2',
            'publicar_en' => 'datetime',
            'abre_en' => 'datetime',
            'fecha_limite' => 'datetime',
            'notificada_en' => 'datetime',
            'acepta_tardias' => 'boolean',
            'duracion_minutos' => 'integer',
            'intentos_maximos' => 'integer',
            'mostrar_respuestas' => 'boolean',
            'resultado_inmediato' => 'boolean',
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
     * @return BelongsTo<Rubro, $this>
     */
    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    /**
     * Dice si algún alumno ya entregó la actividad. Una actividad así no se
     * puede eliminar.
     */
    public function tieneEntregas(): bool
    {
        return $this->entregas()->exists();
    }

    /**
     * @return HasMany<Entrega, $this>
     */
    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class);
    }

    /**
     * Dice si algún alumno ya empezó el examen. A un examen así no se le puede
     * cambiar el rubro, el puntaje ni la duración, y tampoco se puede eliminar.
     */
    public function tieneIntentos(): bool
    {
        return $this->intentos()->exists();
    }

    /**
     * Solo los exámenes tienen intentos.
     *
     * @return HasMany<IntentoExamen, $this>
     */
    public function intentos(): HasMany
    {
        return $this->hasMany(IntentoExamen::class);
    }

    /**
     * Suma de los puntos de las preguntas del examen. Para publicarlo tiene que
     * ser igual a su puntaje máximo.
     */
    public function sumaPuntos(): float
    {
        $centesimas = 0;

        // * Se suma en centésimas porque con decimales 0.1 + 0.2 no da exactamente 0.3.
        foreach (Pregunta::where('actividad_id', $this->id)->get() as $pregunta) {
            $centesimas = $centesimas + (int) round($pregunta->puntos * 100);
        }

        return $centesimas / 100;
    }

    /**
     * Dice si la actividad ya tiene calificaciones que los alumnos pueden ver.
     * A una actividad así no se le puede cambiar el rubro ni el puntaje máximo.
     */
    public function tieneCalificacionesPublicadas(): bool
    {
        return $this->calificaciones()
            ->where('estado', EstadoCalificacion::Publicada)
            ->exists();
    }

    /**
     * @return HasMany<Calificacion, $this>
     */
    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class);
    }
}

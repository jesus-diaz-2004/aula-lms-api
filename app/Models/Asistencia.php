<?php

namespace App\Models;

use App\Enums\EstadoAsistencia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La asistencia de un alumno en una sesión de clase.
 */
#[Fillable(['sesion_clase_id', 'alumno_id', 'estado', 'observacion'])]
class Asistencia extends Model
{
    protected $table = 'asistencias';

    // Igual que el valor por defecto de la columna: la lista empieza con todos presentes.
    protected $attributes = [
        'estado' => 'presente',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoAsistencia::class,
        ];
    }

    /**
     * @return BelongsTo<SesionClase, $this>
     */
    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionClase::class, 'sesion_clase_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'alumno_id');
    }
}

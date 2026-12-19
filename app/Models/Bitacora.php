<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Una entrada de la bitácora de acciones sensibles.
 *
 * ! Nunca guardar el NIP aquí.
 */
#[Fillable([
    'actor_id',
    'actor_nombre',
    'actor_numero_cuenta',
    'accion',
    'objeto_tipo',
    'objeto_id',
    'antes',
    'despues',
    'curso_id',
    'alumno_id',
])]
class Bitacora extends Model
{
    public const NIP_RESTABLECIDO = 'usuario.nip_restablecido';

    public const CALIFICACION_MODIFICADA = 'calificacion.modificada';

    public const CALIFICACION_REGRESADA_A_BORRADOR = 'calificacion.regresada_a_borrador';

    protected $table = 'bitacora';

    // Las entradas no se editan, así que no hay updated_at.
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'antes' => 'array',
            'despues' => 'array',
        ];
    }

    /**
     * Guarda una entrada con los datos de quien hizo la acción.
     */
    public static function registrar(Usuario $actor, string $accion, Usuario $objeto): self
    {
        return self::create([
            'actor_id' => $actor->id,
            'actor_nombre' => $actor->nombre,
            'actor_numero_cuenta' => $actor->numero_cuenta,
            'accion' => $accion,
            'objeto_tipo' => 'usuario',
            'objeto_id' => $objeto->id,
        ]);
    }

    /**
     * Guarda un cambio sobre una calificación publicada, con sus valores de
     * antes y después.
     *
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $despues
     */
    public static function registrarCalificacion(
        Usuario $actor,
        string $accion,
        Calificacion $calificacion,
        array $antes,
        array $despues,
    ): self {
        return self::create([
            'actor_id' => $actor->id,
            'actor_nombre' => $actor->nombre,
            'actor_numero_cuenta' => $actor->numero_cuenta,
            'accion' => $accion,
            'objeto_tipo' => 'calificacion',
            'objeto_id' => $calificacion->id,
            'antes' => $antes,
            'despues' => $despues,
            'curso_id' => $calificacion->actividad->curso_id,
            'alumno_id' => $calificacion->alumno_id,
        ]);
    }
}

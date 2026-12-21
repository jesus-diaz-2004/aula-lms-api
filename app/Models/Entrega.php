<?php

namespace App\Models;

use App\Enums\EstadoEntrega;
use App\Observers\MisPendientesObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * La entrega de un alumno en una tarea, con su texto y sus archivos.
 */
#[ObservedBy(MisPendientesObserver::class)]
#[Fillable(['actividad_id', 'alumno_id', 'texto', 'estado', 'entregada_en'])]
class Entrega extends Model
{
    protected $table = 'entregas';

    // Disco privado: los archivos solo se bajan por la API, con permiso.
    public const DISCO = 'local';

    public const MAX_ARCHIVOS = 5;

    public const MAX_CARACTERES_TEXTO = 10000;

    /**
     * Borra del disco los archivos de una entrega.
     *
     * Las filas de la base de datos no borran el archivo: hay que borrarlo aparte.
     *
     * @param  array<int, string>  $rutas
     */
    public static function borrarDelDisco(array $rutas): void
    {
        foreach ($rutas as $ruta) {
            Storage::disk(self::DISCO)->delete($ruta);
        }
    }

    /**
     * Dice si el docente ya calificó la entrega. Una entrega así no se puede
     * modificar ni retirar, aunque la calificación siga en borrador.
     */
    public function estaCalificada(): bool
    {
        return $this->calificacion !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoEntrega::class,
            'entregada_en' => 'datetime',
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
     * @return HasOne<Calificacion, $this>
     */
    public function calificacion(): HasOne
    {
        return $this->hasOne(Calificacion::class);
    }

    /**
     * @return HasMany<EntregaArchivo, $this>
     */
    public function archivos(): HasMany
    {
        return $this->hasMany(EntregaArchivo::class);
    }
}

<?php

namespace App\Models;

use App\Enums\EstadoMaterial;
use App\Enums\TipoMaterial;
use App\Observers\ContenidoCursoObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Support\Facades\Storage;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Un material (texto, enlace o archivo) dentro de una sección de un curso.
 */
#[ObservedBy(ContenidoCursoObserver::class)]
#[Fillable([
    'curso_id', 'seccion_id', 'tipo', 'titulo', 'contenido', 'url', 'estado', 'orden',
    'nombre_original', 'tamano', 'mime', 'ruta',
])]
class Material extends Model
{
    /**
     * Disco donde se guardan los archivos. Es privado: no se llega a él desde la web.
     */
    public const DISCO = 'local';

    // ! Vive en MongoDB. seccion_id se guarda como texto: así lo busca el DELETE de secciones.
    protected $connection = 'mongodb';

    protected $table = 'materiales';

    /**
     * Borra un archivo del disco. Si la ruta es null (texto o enlace), no hace nada.
     */
    public static function borrarDelDisco(?string $ruta): void
    {
        if ($ruta === null) {
            return;
        }

        Storage::disk(self::DISCO)->delete($ruta);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Mongo guarda lo que le mandes; así los tipos siempre son los mismos.
        return [
            'curso_id' => 'integer',
            'seccion_id' => 'string',
            'orden' => 'integer',
            'tamano' => 'integer',
            'tipo' => TipoMaterial::class,
            'estado' => EstadoMaterial::class,
        ];
    }
}

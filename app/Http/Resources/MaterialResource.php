<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un material que salen en el JSON
 */
class MaterialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Es texto, no número: es el id que genera MongoDB.
            'id' => $this->id,
            // (int) para que la documentación diga número: no puede leer los tipos de MongoDB.
            'curso_id' => (int) $this->curso_id,
            'seccion_id' => $this->seccion_id,
            // texto, enlace o archivo.
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            /** @var string|null Solo en los de tipo texto; en los demás es null. */
            'contenido' => $this->contenido,
            /** @var string|null Solo en los de tipo enlace; en los demás es null. */
            'url' => $this->url,
            // Estos tres solo vienen en los de tipo archivo; en los demás son null.
            // ! La ruta interna no se devuelve: el archivo se descarga por la API.
            /** @var string|null */
            'nombre_original' => $this->nombre_original,
            /** @var int|null Tamaño en bytes. */
            'tamano' => $this->tamano,
            /** @var string|null */
            'mime' => $this->mime,
            // borrador (solo lo ve el docente) o publicado.
            'estado' => $this->estado,
            // Posición dentro de la sección: 1 es el primero.
            'orden' => (int) $this->orden,
        ];
    }
}

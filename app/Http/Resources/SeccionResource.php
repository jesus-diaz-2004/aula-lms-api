<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de una sección que salen en el JSON
 */
class SeccionResource extends JsonResource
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
            'titulo' => $this->titulo,
            /** @var string|null */
            'descripcion' => $this->descripcion,
            // Posición en el curso: 1 es la primera.
            'orden' => (int) $this->orden,
            // Solo sale en el contenido del curso; los demás endpoints de secciones no la traen.
            'materiales' => MaterialResource::collection($this->whenLoaded('materiales')),
        ];
    }
}

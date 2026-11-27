<?php

namespace App\Http\Resources;

use App\Models\SesionClase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una sesión de clase y, si se cargó, su lista de asistencia.
 *
 * @mixin SesionClase
 */
class SesionClaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'curso_id' => $this->curso_id,
            // Solo el día, por ejemplo 2026-11-27.
            'fecha' => $this->fecha->format('Y-m-d'),
            'tema' => $this->tema,
            'asistencias' => AsistenciaResource::collection($this->whenLoaded('asistencias')),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un rubro de evaluación que salen en el JSON
 */
class RubroResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'curso_id' => $this->curso_id,
            'nombre' => $this->nombre,
            // Entero de 1 a 100.
            'porcentaje' => $this->porcentaje,
        ];
    }
}

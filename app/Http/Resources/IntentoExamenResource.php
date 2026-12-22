<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un intento de examen que salen en el JSON.
 */
class IntentoExamenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'examen_id' => $this->actividad_id,
            // 1 para el primer intento, 2 para el segundo, etc.
            'numero' => $this->numero,
            // en_curso, enviado o calificado.
            'estado' => $this->estado,
            'iniciado_en' => $this->iniciado_en,
            'enviado_en' => $this->enviado_en,
        ];
    }
}

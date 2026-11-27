<?php

namespace App\Http\Resources;

use App\Models\Asistencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un renglón de la lista de asistencia: el alumno y cómo llegó a la clase.
 *
 * @mixin Asistencia
 */
class AsistenciaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'alumno_id' => $this->alumno_id,
            'numero_cuenta' => $this->alumno->numero_cuenta,
            'nombre' => $this->alumno->nombre,
            // presente, ausente, retardo o justificado.
            'estado' => $this->estado,
            'observacion' => $this->observacion,
        ];
    }
}

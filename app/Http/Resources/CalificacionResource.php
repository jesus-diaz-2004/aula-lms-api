<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de una calificación para el docente.
 *
 * ! No usarlo para el alumno sin revisar antes que esté publicada.
 */
class CalificacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'actividad_id' => $this->actividad_id,
            'alumno_id' => $this->alumno_id,
            // Es null si se calificó al alumno sin que entregara.
            'entrega_id' => $this->entrega_id,
            // Texto con dos decimales, por ejemplo "8.50".
            'puntaje' => $this->puntaje,
            'comentarios' => $this->comentarios,
            // borrador o publicada.
            'estado' => $this->estado,
            'publicada_en' => $this->publicada_en,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de la entrega de un alumno que salen en el JSON.
 */
class EntregaResource extends JsonResource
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
            // Solo sale cuando la consulta el docente.
            'alumno' => $this->whenLoaded('alumno', function ($alumno) {
                return [
                    /** @var int */
                    'id' => $alumno->id,
                    'numero_cuenta' => $alumno->numero_cuenta,
                    'nombre' => $alumno->nombre,
                ];
            }),
            'texto' => $this->texto,
            // entregada o tardia.
            'estado' => $this->estado,
            'entregada_en' => $this->entregada_en,
            // Solo sale cuando se cargaron los archivos.
            'archivos' => EntregaArchivoResource::collection($this->whenLoaded('archivos')),
        ];
    }
}

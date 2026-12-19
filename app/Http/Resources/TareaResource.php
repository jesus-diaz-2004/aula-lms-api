<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de una tarea que salen en el JSON. Los campos que solo usan los
 * exámenes no se incluyen.
 */
class TareaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'curso_id' => $this->curso_id,
            'rubro_id' => $this->rubro_id,
            // Solo sale cuando se cargó el rubro, como en el listado.
            'rubro' => new RubroResource($this->whenLoaded('rubro')),
            'titulo' => $this->titulo,
            'instrucciones' => $this->instrucciones,
            // Texto con dos decimales, por ejemplo "10.00".
            'puntaje_maximo' => $this->puntaje_maximo,
            'fecha_limite' => $this->fecha_limite,
            'acepta_tardias' => $this->acepta_tardias,
            // borrador, programada o publicada.
            'estado' => $this->estado,
            // Solo sale en el listado del alumno, que carga nada más su propia
            // entrega y su calificación publicada.
            'mi_estado' => $this->whenLoaded('entregas', function () {
                // * "calificada" solo cuando ya se publicó; un borrador no cuenta.
                if ($this->relationLoaded('calificaciones') && $this->calificaciones->isNotEmpty()) {
                    return 'calificada';
                }

                $entrega = $this->entregas->first();

                if ($entrega === null) {
                    return 'pendiente';
                }

                return $entrega->estado;
            }),
        ];
    }
}

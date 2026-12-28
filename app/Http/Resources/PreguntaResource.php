<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de una pregunta que ve el docente.
 *
 * ! Lleva la respuesta correcta: no usar para el alumno que presenta el examen.
 */
class PreguntaResource extends JsonResource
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
            'examen_id' => (int) $this->actividad_id,
            // Posición en el examen: 1 es la primera.
            'orden' => (int) $this->orden,
            // opcion_multiple o verdadero_falso.
            'tipo' => $this->tipo,
            // HTML ya limpio, igual que el texto de las opciones.
            'enunciado' => $this->enunciado,
            /** @var array<int, array{id: string, texto: string}> Cada una con su id y su texto. Vacía en las de verdadero o falso. */
            'opciones' => $this->opciones,
            /** @var string|bool El id de la opción correcta, o true o false. */
            'respuesta_correcta' => $this->respuesta_correcta,
            'puntos' => (float) $this->puntos,
        ];
    }
}

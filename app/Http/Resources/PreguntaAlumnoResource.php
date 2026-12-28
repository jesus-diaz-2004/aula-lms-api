<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de una pregunta que ve el alumno mientras presenta el examen.
 *
 * ! No lleva la respuesta correcta ni los datos para calificar.
 */
class PreguntaAlumnoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Es texto, no número: es el id que genera MongoDB.
            'id' => $this->id,
            // Posición en el examen: 1 es la primera.
            'orden' => (int) $this->orden,
            // opcion_multiple o verdadero_falso.
            'tipo' => $this->tipo,
            'enunciado' => $this->enunciado,
            /** @var array<int, array{id: string, texto: string}> Cada una con su id y su texto. Vacía en las de verdadero o falso. */
            'opciones' => $this->opciones,
            'puntos' => (float) $this->puntos,
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Actividad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un examen que salen en el JSON. Los campos que solo usan las tareas
 * no se incluyen.
 *
 * @mixin Actividad
 */
class ExamenResource extends JsonResource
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
            'titulo' => $this->titulo,
            'instrucciones' => $this->instrucciones,
            // Texto con dos decimales, por ejemplo "10.00".
            'puntaje_maximo' => $this->puntaje_maximo,
            // Solo se puede iniciar entre estas dos fechas.
            'abre_en' => $this->abre_en,
            'fecha_limite' => $this->fecha_limite,
            'duracion_minutos' => $this->duracion_minutos,
            'intentos_maximos' => $this->intentos_maximos,
            // Si el alumno ve su resultado al terminar o hasta que se publique.
            'resultado_inmediato' => $this->resultado_inmediato,
            // Si el alumno ve las respuestas cuando el examen cierre.
            'mostrar_respuestas' => $this->mostrar_respuestas,
            // borrador, programada o publicada.
            'estado' => $this->estado,
        ];
    }
}

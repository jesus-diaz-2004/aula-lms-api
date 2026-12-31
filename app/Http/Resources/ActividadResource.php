<?php

namespace App\Http\Resources;

use App\Enums\EstadoIntento;
use App\Enums\TipoActividad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una tarea o un examen en la lista de actividades de un curso. `tipo` dice
 * cuál de los dos es.
 */
class ActividadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // tarea o examen.
            'tipo' => $this->tipo,
            'curso_id' => $this->curso_id,
            'rubro_id' => $this->rubro_id,
            // Solo sale cuando se cargó el rubro, como en el listado.
            'rubro' => new RubroResource($this->whenLoaded('rubro')),
            // Unidad donde se muestra; null si no está en ninguna. En un examen siempre es null.
            'seccion_id' => $this->seccion_id,
            'titulo' => $this->titulo,
            'instrucciones' => $this->instrucciones,
            // Texto con dos decimales, por ejemplo "10.00".
            'puntaje_maximo' => $this->puntaje_maximo,
            // En un examen es la fecha de cierre.
            'fecha_limite' => $this->fecha_limite,
            // En un examen siempre es false.
            'acepta_tardias' => $this->acepta_tardias,
            // Los siguientes son solo de los exámenes; en una tarea van en null.
            'abre_en' => $this->soloExamen($this->abre_en),
            'duracion_minutos' => $this->soloExamen($this->duracion_minutos),
            'intentos_maximos' => $this->soloExamen($this->intentos_maximos),
            'resultado_inmediato' => $this->soloExamen($this->resultado_inmediato),
            'mostrar_respuestas' => $this->soloExamen($this->mostrar_respuestas),
            // borrador, programada o publicada.
            'estado' => $this->estado,
            // Solo sale en el listado del alumno, que carga nada más lo suyo:
            // pendiente, en_curso (examen), entregada, tardia (tarea) o calificada.
            'mi_estado' => $this->whenLoaded('entregas', function () {
                return $this->miEstado();
            }),
        ];
    }

    private function soloExamen(mixed $valor): mixed
    {
        if ($this->tipo === TipoActividad::Examen) {
            return $valor;
        }

        return null;
    }

    private function miEstado(): string
    {
        // * "calificada" solo cuando ya se publicó; un borrador no cuenta.
        if ($this->calificaciones->isNotEmpty()) {
            return 'calificada';
        }

        if ($this->tipo === TipoActividad::Examen) {
            return $this->miEstadoEnExamen();
        }

        $entrega = $this->entregas->first();

        if ($entrega === null) {
            return 'pendiente';
        }

        return $entrega->estado->value;
    }

    private function miEstadoEnExamen(): string
    {
        if ($this->intentos->isEmpty()) {
            return 'pendiente';
        }

        foreach ($this->intentos as $intento) {
            if ($intento->estado === EstadoIntento::EnCurso) {
                return 'en_curso';
            }
        }

        return 'entregada';
    }
}

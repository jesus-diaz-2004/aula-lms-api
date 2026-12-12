<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calificaciones\GuardarCalificacionRequest;
use App\Http\Resources\CalificacionResource;
use App\Models\Actividad;
use App\Models\Calificacion;
use App\Models\Entrega;
use App\Models\GrupoAlumno;
use App\Models\Usuario;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Evaluación', weight: 8)]
class CalificacionController extends Controller
{
    /**
     * Calificar a un alumno
     *
     * Guarda el puntaje y los comentarios (opcionales) del alumno en la
     * actividad. La primera vez se crea como borrador, que el alumno no ve; si
     * ya tenía calificación, se cambia. También se puede calificar a quien no
     * entregó. Solo lo hace el docente del curso. Si el alumno no está activo
     * en el grupo, responde 404.
     */
    public function update(GuardarCalificacionRequest $request, Actividad $actividad, Usuario $alumno): JsonResponse
    {
        $esDelGrupo = GrupoAlumno::activos()
            ->where('grupo_id', $actividad->curso->grupo_id)
            ->where('alumno_id', $alumno->id)
            ->exists();

        if (! $esDelGrupo) {
            abort(404);
        }

        // Si el alumno no entregó, la calificación se guarda sin entrega.
        $entregaId = Entrega::where('actividad_id', $actividad->id)
            ->where('alumno_id', $alumno->id)
            ->value('id');

        // TODO: HU-31 T4 registrar en la bitácora si la calificación ya estaba publicada.
        // * El estado no se toca: una calificación publicada sigue publicada.
        $calificacion = Calificacion::updateOrCreate([
            'actividad_id' => $actividad->id,
            'alumno_id' => $alumno->id,
        ], [
            'entrega_id' => $entregaId,
            'puntaje' => $request->puntaje,
            'comentarios' => $request->comentarios,
            'calificada_por' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Calificación guardada.',
            'calificacion' => new CalificacionResource($calificacion),
        ]);
    }
}

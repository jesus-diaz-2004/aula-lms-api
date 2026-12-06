<?php

namespace App\Http\Controllers\Api;

use App\Enums\TipoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tareas\ActualizarTareaRequest;
use App\Http\Requests\Tareas\RegistrarTareaRequest;
use App\Http\Resources\TareaResource;
use App\Models\Actividad;
use App\Models\Curso;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class TareaController extends Controller
{
    /**
     * Registrar una tarea
     *
     * Crea una tarea en el curso. Se guarda como borrador: los alumnos
     * todavía no la ven. Si no se indica, no acepta entregas tardías.
     */
    public function store(RegistrarTareaRequest $request, Curso $curso): JsonResponse
    {
        $tarea = $curso->actividades()->create([
            'tipo' => TipoActividad::Tarea,
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'fecha_limite' => $request->fecha_limite,
            'acepta_tardias' => $request->boolean('acepta_tardias'),
        ]);

        // Se vuelve a leer para que el JSON lleve el estado que puso la base de datos.
        $tarea->refresh();

        return response()->json([
            'message' => 'Tarea registrada.',
            'tarea' => new TareaResource($tarea),
        ], 201);
    }

    /**
     * Editar una tarea
     *
     * Cambia el título, las instrucciones, el rubro, el puntaje máximo, la
     * fecha límite y si acepta entregas tardías.
     */
    public function update(ActualizarTareaRequest $request, Actividad $tarea): JsonResponse
    {
        $tarea->update([
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'fecha_limite' => $request->fecha_limite,
            'acepta_tardias' => $request->boolean('acepta_tardias'),
        ]);

        return response()->json([
            'message' => 'Tarea actualizada.',
            'tarea' => new TareaResource($tarea),
        ]);
    }

    /**
     * Eliminar una tarea
     *
     * Borra la tarea del curso.
     */
    public function destroy(Actividad $tarea): JsonResponse
    {
        Gate::authorize('gestionarTareas', $tarea->curso);

        // TODO: HU-26 tarea 5: no borrar si ya tiene entregas.
        $tarea->delete();

        return response()->json([
            'message' => 'Tarea eliminada.',
        ]);
    }
}

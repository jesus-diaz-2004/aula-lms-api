<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rubros\ActualizarRubroRequest;
use App\Http\Requests\Rubros\RegistrarRubroRequest;
use App\Http\Resources\RubroResource;
use App\Models\Curso;
use App\Models\Rubro;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Evaluación', weight: 8)]
class RubroController extends Controller
{
    /**
     * Listar los rubros de un curso
     *
     * Devuelve los rubros en el orden en que se crearon, la suma de sus
     * porcentajes y si la suma es válida. Solo es válida si es exactamente
     * 100: sin eso no se pueden publicar tareas ni exámenes.
     */
    public function index(Curso $curso): JsonResponse
    {
        // TODO: HU-25 tarea 6 revisar que sea el docente asignado o un alumno del grupo.

        $rubros = $curso->rubros()->orderBy('id')->get();

        $suma = 0;

        foreach ($rubros as $rubro) {
            $suma += $rubro->porcentaje;
        }

        return response()->json([
            'data' => [
                'curso_id' => $curso->id,
                'rubros' => RubroResource::collection($rubros),
                'suma_porcentajes' => $suma,
                // * Los porcentajes son enteros, así que la comparación es exacta.
                'suma_valida' => $suma === 100,
            ],
        ]);
    }

    /**
     * Registrar un rubro
     *
     * Agrega un rubro de evaluación al curso con su nombre y su porcentaje.
     * Los rubros pueden guardarse aunque no sumen 100%.
     */
    public function store(RegistrarRubroRequest $request, Curso $curso): JsonResponse
    {
        $rubro = $curso->rubros()->create([
            'nombre' => $request->nombre,
            'porcentaje' => $request->porcentaje,
        ]);

        return response()->json([
            'message' => 'Rubro registrado.',
            'rubro' => new RubroResource($rubro),
        ], 201);
    }

    /**
     * Editar un rubro
     *
     * Cambia el nombre y el porcentaje del rubro.
     */
    public function update(ActualizarRubroRequest $request, Rubro $rubro): JsonResponse
    {
        $rubro->update([
            'nombre' => $request->nombre,
            'porcentaje' => $request->porcentaje,
        ]);

        return response()->json([
            'message' => 'Rubro actualizado.',
            'rubro' => new RubroResource($rubro),
        ]);
    }

    /**
     * Eliminar un rubro
     *
     * Borra el rubro del curso. Si el rubro ya tiene tareas o exámenes,
     * responde 409 y no borra nada.
     */
    public function destroy(Rubro $rubro): JsonResponse
    {
        // TODO: HU-25 tarea 6 revisar que sea el docente asignado al curso del rubro.

        // ! Sin esta revisión, las actividades se quedarían sin rubro.
        if ($rubro->tieneActividades()) {
            return response()->json([
                'message' => 'No se puede eliminar un rubro que tiene actividades asignadas.',
            ], 409);
        }

        $rubro->delete();

        return response()->json([
            'message' => 'Rubro eliminado.',
        ]);
    }
}

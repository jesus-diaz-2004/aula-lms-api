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
     * Borra el rubro del curso.
     */
    public function destroy(Rubro $rubro): JsonResponse
    {
        // TODO: HU-25 tarea 6 revisar que sea el docente asignado al curso del rubro.
        // TODO: HU-25 tarea 4 impedir borrar un rubro que tenga actividades.

        $rubro->delete();

        return response()->json([
            'message' => 'Rubro eliminado.',
        ]);
    }
}

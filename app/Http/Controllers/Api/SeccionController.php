<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Secciones\ActualizarSeccionRequest;
use App\Http\Requests\Secciones\RegistrarSeccionRequest;
use App\Http\Requests\Secciones\ReordenarSeccionesRequest;
use App\Http\Resources\SeccionResource;
use App\Models\Curso;
use App\Models\Seccion;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Contenido', weight: 6)]
class SeccionController extends Controller
{
    /**
     * Registrar una sección
     *
     * Agrega una sección al curso. El título es obligatorio y la descripción
     * es opcional. La sección nueva queda al final de las que ya existen.
     */
    public function store(RegistrarSeccionRequest $request, Curso $curso): JsonResponse
    {
        // * Se toma el orden más alto y no el total, porque al borrar secciones quedan huecos.
        $ordenMayor = Seccion::where('curso_id', $curso->id)->max('orden');

        if ($ordenMayor === null) {
            $ordenMayor = 0;
        }

        $seccion = Seccion::create([
            'curso_id' => $curso->id,
            'titulo' => $request->titulo,
            'descripcion' => $request->descripcion,
            'orden' => $ordenMayor + 1,
        ]);

        return response()->json([
            'message' => 'Sección registrada.',
            'seccion' => new SeccionResource($seccion),
        ], 201);
    }

    /**
     * Editar una sección
     *
     * Cambia el título y la descripción. Mandar la descripción en null la
     * quita. El orden no se cambia aquí, sino al reordenar.
     */
    public function update(ActualizarSeccionRequest $request, Seccion $seccion): JsonResponse
    {
        $seccion->update([
            'titulo' => $request->titulo,
            'descripcion' => $request->descripcion,
        ]);

        return response()->json([
            'message' => 'Sección actualizada.',
            'seccion' => new SeccionResource($seccion),
        ]);
    }

    /**
     * Reordenar las secciones de un curso
     *
     * Recibe los ids de todas las secciones del curso en el orden nuevo: la
     * primera de la lista queda con orden 1. Devuelve las secciones ya
     * ordenadas.
     */
    public function reordenar(ReordenarSeccionesRequest $request, Curso $curso): JsonResponse
    {
        $orden = 1;

        foreach ($request->secciones as $id) {
            // El curso_id evita tocar una sección de otro curso.
            Seccion::where('id', $id)
                ->where('curso_id', $curso->id)
                ->update(['orden' => $orden]);

            $orden++;
        }

        $secciones = Seccion::where('curso_id', $curso->id)->orderBy('orden')->get();

        return response()->json([
            'message' => 'Orden actualizado.',
            'secciones' => SeccionResource::collection($secciones),
        ]);
    }
}

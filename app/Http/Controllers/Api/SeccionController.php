<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Secciones\RegistrarSeccionRequest;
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
}

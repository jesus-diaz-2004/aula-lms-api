<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoMaterial;
use App\Enums\TipoMaterial;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materiales\RegistrarMaterialRequest;
use App\Http\Resources\MaterialResource;
use App\Models\Material;
use App\Models\Seccion;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Contenido', weight: 6)]
class MaterialController extends Controller
{
    /**
     * Registrar un material
     *
     * Agrega un texto o un enlace a la sección. Se crea como borrador, así que
     * los alumnos no lo ven hasta que se publique. Queda al final de los
     * materiales de la sección. Un texto pide `contenido` y su HTML se limpia
     * antes de guardarlo; un enlace pide una `url` http o https.
     */
    public function store(RegistrarMaterialRequest $request, Seccion $seccion): JsonResponse
    {
        // * Se toma el orden más alto y no el total, porque al borrar o mover quedan huecos.
        $ordenMayor = Material::where('seccion_id', (string) $seccion->id)->max('orden');

        if ($ordenMayor === null) {
            $ordenMayor = 0;
        }

        // * Un texto guarda solo su HTML (ya limpio) y un enlace solo su URL.
        $contenido = null;
        $url = null;

        if ($request->tipo === TipoMaterial::Texto->value) {
            $contenido = $request->contenido;
        } else {
            $url = $request->url;
        }

        $material = Material::create([
            // El curso se copia de la sección para no tener que buscarla cada vez.
            'curso_id' => $seccion->curso_id,
            'seccion_id' => (string) $seccion->id,
            'tipo' => $request->tipo,
            'titulo' => $request->titulo,
            'contenido' => $contenido,
            'url' => $url,
            'estado' => EstadoMaterial::Borrador,
            'orden' => $ordenMayor + 1,
        ]);

        return response()->json([
            'message' => 'Material registrado.',
            'material' => new MaterialResource($material),
        ], 201);
    }
}

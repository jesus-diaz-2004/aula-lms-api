<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionResource;
use App\Models\Curso;
use App\Models\Material;
use App\Models\Seccion;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

#[Group('Contenido', weight: 6)]
class CursoContenidoController extends Controller
{
    /**
     * Ver el contenido de un curso
     *
     * Devuelve las secciones del curso en su orden y, dentro de cada una, sus
     * materiales también en orden. Lo pueden ver el administrador, el docente
     * asignado y los alumnos activos del grupo del curso.
     */
    public function index(Curso $curso): AnonymousResourceCollection
    {
        Gate::authorize('view', $curso);

        $secciones = Seccion::where('curso_id', $curso->id)->orderBy('orden')->get();

        // TODO: HU-21 tarea 2: el alumno solo debe recibir los materiales publicados.
        // * Todos los materiales del curso en una sola consulta, en lugar de una por sección.
        $materiales = Material::where('curso_id', $curso->id)->orderBy('orden')->get();

        // Se reparten por sección. Como ya vienen ordenados, cada lista queda en orden.
        $porSeccion = [];

        foreach ($materiales as $material) {
            $porSeccion[$material->seccion_id][] = $material;
        }

        foreach ($secciones as $seccion) {
            $lista = [];

            if (isset($porSeccion[(string) $seccion->id])) {
                $lista = $porSeccion[(string) $seccion->id];
            }

            // No hay relación de Eloquent entre ellas: la lista se le pega a mano.
            $seccion->setRelation('materiales', collect($lista));
        }

        return SeccionResource::collection($secciones);
    }
}

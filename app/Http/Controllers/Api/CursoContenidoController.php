<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoMaterial;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionResource;
use App\Models\Curso;
use App\Models\Material;
use App\Models\Seccion;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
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
     * asignado y los alumnos activos del grupo del curso. El docente y el
     * administrador ven también los borradores; el alumno solo ve los
     * materiales publicados y las secciones que tienen alguno.
     */
    public function index(Request $request, Curso $curso): AnonymousResourceCollection
    {
        Gate::authorize('view', $curso);

        $secciones = Seccion::where('curso_id', $curso->id)->orderBy('orden')->get();

        // * El docente y el administrador ven todo, incluidos los borradores.
        $esAlumno = $request->user()->rol === Rol::Alumno;

        // * Todos los materiales del curso en una sola consulta, en lugar de una por sección.
        $consulta = Material::where('curso_id', $curso->id);

        // ! El alumno nunca debe recibir un borrador.
        if ($esAlumno) {
            $consulta->where('estado', EstadoMaterial::Publicado->value);
        }

        $materiales = $consulta->orderBy('orden')->get();

        // Se reparten por sección. Como ya vienen ordenados, cada lista queda en orden.
        $porSeccion = [];

        foreach ($materiales as $material) {
            $porSeccion[$material->seccion_id][] = $material;
        }

        $visibles = [];

        foreach ($secciones as $seccion) {
            $lista = [];

            if (isset($porSeccion[(string) $seccion->id])) {
                $lista = $porSeccion[(string) $seccion->id];
            }

            // * Al alumno no se le muestran las secciones sin materiales publicados.
            if ($esAlumno && count($lista) === 0) {
                continue;
            }

            // No hay relación de Eloquent entre ellas: la lista se le pega a mano.
            $seccion->setRelation('materiales', collect($lista));
            $visibles[] = $seccion;
        }

        return SeccionResource::collection(collect($visibles));
    }
}

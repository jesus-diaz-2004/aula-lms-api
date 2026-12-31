<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoMaterial;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Resources\SeccionResource;
use App\Models\Curso;
use App\Models\Material;
use App\Models\Seccion;
use App\Services\ContenidoCursoCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
     * materiales publicados y las secciones que tienen algún material o tarea
     * publicados.
     *
     * Las tareas no vienen aquí: se piden en la lista de actividades del curso
     * y su `seccion_id` dice en qué sección van.
     *
     * @response array{data: SeccionResource[]}
     */
    // * @response le dice a Scramble la forma de la respuesta, que no la ve porque sale de la caché.
    public function index(Request $request, Curso $curso): JsonResponse
    {
        // ! El permiso se revisa siempre, antes de leer la caché.
        Gate::authorize('view', $curso);

        // * El docente y el administrador ven todo, incluidos los borradores.
        $esAlumno = $request->user()->rol === Rol::Alumno;

        // * Se guarda en Redis; ContenidoCursoCache la borra cuando algo cambia.
        $contenido = Cache::remember(ContenidoCursoCache::clave($curso->id, $esAlumno), now()->addHour(), function () use ($curso, $esAlumno) {
            return $this->buscarContenido($curso, $esAlumno);
        });

        return response()->json($contenido);
    }

    /**
     * Busca en MongoDB las secciones del curso con sus materiales y las
     * devuelve ya convertidas al JSON de la respuesta.
     *
     * @return array<string, mixed>
     */
    private function buscarContenido(Curso $curso, bool $esAlumno): array
    {
        $secciones = Seccion::where('curso_id', $curso->id)->orderBy('orden')->get();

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

        // Las secciones que tienen alguna tarea publicada.
        $conTareas = $curso->actividades()
            ->where('estado', EstadoActividad::Publicada)
            ->whereNotNull('seccion_id')
            ->pluck('seccion_id')
            ->all();

        $visibles = [];

        foreach ($secciones as $seccion) {
            $lista = [];

            if (isset($porSeccion[(string) $seccion->id])) {
                $lista = $porSeccion[(string) $seccion->id];
            }

            $tieneTareas = in_array((string) $seccion->id, $conTareas, true);

            // * Al alumno no se le muestran las secciones sin nada publicado.
            if ($esAlumno && count($lista) === 0 && ! $tieneTareas) {
                continue;
            }

            // No hay relación de Eloquent entre ellas: la lista se le pega a mano.
            $seccion->setRelation('materiales', collect($lista));
            $visibles[] = $seccion;
        }

        // ! Se guarda el JSON en arreglos simples y no los modelos: la caché
        // solo acepta las clases de config/cache.php y así no hay que tocarlo.
        return SeccionResource::collection(collect($visibles))->response()->getData(true);
    }
}

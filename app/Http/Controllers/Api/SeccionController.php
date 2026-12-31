<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoMaterial;
use App\Http\Controllers\Controller;
use App\Http\Requests\Secciones\ActualizarSeccionRequest;
use App\Http\Requests\Secciones\CambiarEstadoSeccionRequest;
use App\Http\Requests\Secciones\EliminarSeccionRequest;
use App\Http\Requests\Secciones\RegistrarSeccionRequest;
use App\Http\Requests\Secciones\ReordenarSeccionesRequest;
use App\Http\Resources\MaterialResource;
use App\Http\Resources\SeccionResource;
use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Material;
use App\Models\Seccion;
use App\Services\ContenidoCursoCache;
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

        // ! El update() masivo no avisa al observer: la caché se borra a mano.
        ContenidoCursoCache::olvidar($curso->id);

        $secciones = Seccion::where('curso_id', $curso->id)->orderBy('orden')->get();

        return response()->json([
            'message' => 'Orden actualizado.',
            'secciones' => SeccionResource::collection($secciones),
        ]);
    }

    /**
     * Publicar u ocultar toda una sección
     *
     * Pone el mismo estado a todos los materiales de la sección: con
     * `publicado` los alumnos los ven de inmediato y con `borrador` vuelven a
     * quedar ocultos. Devuelve los materiales de la sección ya ordenados.
     */
    public function cambiarEstado(CambiarEstadoSeccionRequest $request, Seccion $seccion): JsonResponse
    {
        $estado = EstadoMaterial::from($request->estado);

        // * Todos reciben el mismo valor, así que basta con una sola consulta.
        // update() no usa los casts del modelo: se manda el texto del estado.
        Material::where('seccion_id', (string) $seccion->id)->update(['estado' => $estado->value]);

        // ! El update() masivo no avisa al observer: la caché se borra a mano.
        ContenidoCursoCache::olvidar($seccion->curso_id);

        $materiales = Material::where('seccion_id', (string) $seccion->id)->orderBy('orden')->get();

        $mensaje = 'Se ocultaron los materiales de la sección.';

        if ($estado === EstadoMaterial::Publicado) {
            $mensaje = 'Se publicaron los materiales de la sección.';
        }

        return response()->json([
            'message' => $mensaje,
            'materiales' => MaterialResource::collection($materiales),
        ]);
    }

    /**
     * Eliminar una sección
     *
     * Si la sección tiene materiales, responde 409 con cuántos son y no borra
     * nada. Para borrarla junto con sus materiales (y sus archivos), se repite
     * la petición con confirmar=1 en la URL.
     *
     * Sus tareas no se borran: quedan sin unidad (`seccion_id` en null).
     */
    public function destroy(EliminarSeccionRequest $request, Seccion $seccion): JsonResponse
    {
        // ! Los materiales guardan seccion_id como texto (el id de la sección).
        $materiales = Material::where('seccion_id', (string) $seccion->id)->get();

        $totalMateriales = count($materiales);

        if ($totalMateriales > 0 && ! $request->boolean('confirmar')) {
            return response()->json([
                'message' => 'La sección tiene materiales. Confirma para eliminarla junto con ellos.',
                'materiales' => $totalMateriales,
            ], 409);
        }

        // * Primero los materiales: si algo falla, la sección sigue ahí y se puede intentar de nuevo.
        Material::where('seccion_id', (string) $seccion->id)->delete();

        // Después sus archivos: si alguno no se borra, solo queda un archivo suelto que nadie ve.
        foreach ($materiales as $material) {
            Material::borrarDelDisco($material->ruta);
        }

        // ! Las tareas no se borran: pueden tener entregas y calificaciones de los alumnos.
        Actividad::where('seccion_id', (string) $seccion->id)->update(['seccion_id' => null]);

        $seccion->delete();

        return response()->json([
            'message' => 'Sección eliminada.',
        ]);
    }
}

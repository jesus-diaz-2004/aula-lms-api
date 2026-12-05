<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rubros\ActualizarRubroRequest;
use App\Http\Requests\Rubros\CopiarRubrosRequest;
use App\Http\Requests\Rubros\RegistrarRubroRequest;
use App\Http\Resources\RubroResource;
use App\Models\Curso;
use App\Models\Rubro;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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
        // * Los ve quien puede entrar al curso: su docente, sus alumnos activos y el administrador.
        Gate::authorize('view', $curso);

        return response()->json([
            'data' => $this->listado($curso),
        ]);
    }

    /**
     * Copiar los rubros de otro curso
     *
     * Copia los nombres y porcentajes de los rubros de otro curso del mismo
     * docente; no copia actividades ni calificaciones. Si el curso ya tiene
     * rubros, responde 409 con cuántos son y no cambia nada: para
     * reemplazarlos se repite la petición con `confirmar` en true. Si alguno
     * de sus rubros ya tiene actividades, responde 409 y no se permite.
     */
    public function copiar(CopiarRubrosRequest $request, Curso $curso): JsonResponse
    {
        $actuales = $curso->rubros()->get();

        // * Se revisa antes que la confirmación: con actividades no se permite ni confirmando.
        foreach ($actuales as $rubro) {
            if ($rubro->tieneActividades()) {
                return response()->json([
                    'message' => 'No se pueden reemplazar los rubros: alguno ya tiene actividades asignadas.',
                ], 409);
            }
        }

        $totalActuales = count($actuales);

        if ($totalActuales > 0 && ! $request->boolean('confirmar')) {
            return response()->json([
                'message' => 'El curso ya tiene rubros. Confirma para reemplazarlos.',
                'rubros' => $totalActuales,
            ], 409);
        }

        $origen = Curso::find($request->curso_origen_id);

        // ! Todo o nada: si algo falla, el curso se queda con sus rubros de antes.
        DB::transaction(function () use ($curso, $origen) {
            $curso->rubros()->delete();

            foreach ($origen->rubros()->orderBy('id')->get() as $rubro) {
                $curso->rubros()->create([
                    'nombre' => $rubro->nombre,
                    'porcentaje' => $rubro->porcentaje,
                ]);
            }
        });

        return response()->json([
            'message' => 'Rubros copiados.',
            'data' => $this->listado($curso),
        ], 201);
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
        // El permiso va primero, para no decirle a cualquiera si el rubro tiene actividades.
        Gate::authorize('gestionarRubros', $rubro->curso);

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

    /**
     * Arma la lista de rubros del curso con la suma de sus porcentajes.
     * La usan el listado y la copia, para que respondan igual.
     *
     * @return array<string, mixed>
     */
    private function listado(Curso $curso): array
    {
        $rubros = $curso->rubros()->orderBy('id')->get();

        $suma = 0;

        foreach ($rubros as $rubro) {
            $suma += $rubro->porcentaje;
        }

        return [
            'curso_id' => $curso->id,
            'rubros' => RubroResource::collection($rubros),
            'suma_porcentajes' => $suma,
            // * Los porcentajes son enteros, así que la comparación es exacta.
            'suma_valida' => $suma === 100,
        ];
    }
}

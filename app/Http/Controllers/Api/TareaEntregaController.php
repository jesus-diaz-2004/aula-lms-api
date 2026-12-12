<?php

namespace App\Http\Controllers\Api;

use App\Enums\TipoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entregas\ConsultarEntregasRequest;
use App\Http\Resources\EntregaResource;
use App\Models\Actividad;
use App\Models\Entrega;
use App\Models\GrupoAlumno;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class TareaEntregaController extends Controller
{
    /**
     * Listar las entregas de una tarea
     *
     * Devuelve a todos los alumnos activos del grupo, ordenados por nombre,
     * con su estado: sin_entrega, entregada, tardia o calificada. Acepta en la
     * URL: estado y buscar (parte del número de cuenta o del nombre). El
     * resumen siempre cuenta al grupo completo, aunque se use un filtro. Solo
     * la ve el docente del curso.
     */
    public function index(ConsultarEntregasRequest $request, Actividad $tarea): JsonResponse
    {
        // Los exámenes están en la misma tabla, pero no tienen entregas.
        if ($tarea->tipo !== TipoActividad::Tarea) {
            abort(404);
        }

        // El join permite ordenar por el nombre del alumno.
        // ! Los dados de baja no son alumnos del curso.
        $miembros = GrupoAlumno::query()
            ->join('usuarios', 'usuarios.id', '=', 'grupo_alumnos.alumno_id')
            ->select('grupo_alumnos.*')
            ->where('grupo_alumnos.grupo_id', $tarea->curso->grupo_id)
            ->activos()
            ->with('alumno')
            ->orderBy('usuarios.nombre')
            ->orderBy('grupo_alumnos.id')
            ->get();

        // Todas las entregas en una sola consulta, para buscarlas por alumno.
        $entregas = $tarea->entregas()->get()->keyBy('alumno_id');

        $alumnos = [];
        $entregaron = 0;
        $porCalificar = 0;

        foreach ($miembros as $miembro) {
            $entrega = $entregas->get($miembro->alumno_id);
            $estado = $this->estadoDe($entrega);

            // * Primero se cuenta y después se filtra: el resumen es de todo el grupo.
            if ($entrega !== null) {
                $entregaron++;

                if ($estado !== 'calificada') {
                    $porCalificar++;
                }
            }

            if ($request->filled('estado') && $request->estado !== $estado) {
                continue;
            }

            if ($request->filled('buscar') && ! $this->coincide($miembro, $request->buscar)) {
                continue;
            }

            $fila = [
                'alumno_id' => $miembro->alumno_id,
                'numero_cuenta' => $miembro->alumno->numero_cuenta,
                'nombre' => $miembro->alumno->nombre,
                'estado' => $estado,
                // Los dos van vacíos si el alumno no ha entregado.
                'entrega_id' => null,
                'entregada_en' => null,
            ];

            if ($entrega !== null) {
                $fila['entrega_id'] = $entrega->id;
                $fila['entregada_en'] = $entrega->entregada_en;
            }

            $alumnos[] = $fila;
        }

        return response()->json([
            'data' => [
                'tarea_id' => $tarea->id,
                'resumen' => [
                    'total_alumnos' => $miembros->count(),
                    'entregaron' => $entregaron,
                    'faltan' => $miembros->count() - $entregaron,
                    'por_calificar' => $porCalificar,
                ],
                'alumnos' => $alumnos,
            ],
        ]);
    }

    /**
     * Ver una entrega
     *
     * Devuelve el texto de la entrega, los datos de sus archivos y quién la
     * hizo. El id sale en la lista de entregas de la tarea. Solo la ve el
     * docente del curso; el alumno consulta la suya desde la tarea.
     */
    public function show(Entrega $entrega): JsonResponse
    {
        Gate::authorize('verEntregas', $entrega->actividad->curso);

        $entrega->load(['alumno', 'archivos']);

        return response()->json([
            'data' => new EntregaResource($entrega),
        ]);
    }

    /**
     * Estado que ve el docente. Si ya calificó, importa más que si fue tardía.
     */
    private function estadoDe(?Entrega $entrega): string
    {
        if ($entrega === null) {
            return 'sin_entrega';
        }

        if ($entrega->estaCalificada()) {
            return 'calificada';
        }

        return $entrega->estado->value;
    }

    /**
     * Dice si el texto está en el nombre o en el número de cuenta, sin
     * importar mayúsculas.
     */
    private function coincide(GrupoAlumno $miembro, string $texto): bool
    {
        if (mb_stripos($miembro->alumno->nombre, $texto) !== false) {
            return true;
        }

        return mb_stripos($miembro->alumno->numero_cuenta, $texto) !== false;
    }
}

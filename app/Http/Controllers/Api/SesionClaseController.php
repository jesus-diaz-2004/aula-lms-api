<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoAsistencia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencias\ActualizarSesionRequest;
use App\Http\Requests\Asistencias\RegistrarSesionRequest;
use App\Http\Resources\SesionClaseResource;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Models\SesionClase;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

#[Group('Asistencia', weight: 7)]
class SesionClaseController extends Controller
{
    /**
     * Listar las sesiones de un curso
     *
     * Devuelve las sesiones del curso de la más reciente a la más antigua, sin
     * la lista de asistencia. Para ver la lista se abre la sesión.
     */
    public function index(Curso $curso): AnonymousResourceCollection
    {
        Gate::authorize('consultarAsistencia', $curso);

        // El id desempata, aunque no puede haber dos sesiones el mismo día.
        $sesiones = $curso->sesiones()
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return SesionClaseResource::collection($sesiones);
    }

    /**
     * Ver una sesión con su lista de asistencia
     *
     * Devuelve la sesión y la asistencia de cada alumno, ordenada por nombre.
     */
    public function show(SesionClase $sesion): SesionClaseResource
    {
        // El permiso se revisa sobre el curso al que pertenece la sesión.
        Gate::authorize('consultarAsistencia', $sesion->curso);

        $this->cargarLista($sesion);

        return new SesionClaseResource($sesion);
    }

    /**
     * Registrar una sesión de clase
     *
     * Crea la sesión del día y su lista de asistencia en una sola petición. La
     * lista trae a todos los alumnos activos del grupo del curso. En
     * `asistencias` solo hace falta mandar a los que no están presentes: los
     * que no vengan quedan como presentes.
     */
    public function store(RegistrarSesionRequest $request, Curso $curso): JsonResponse
    {
        // Lo que mandó el docente, buscable por el id del alumno.
        $enviadas = [];

        foreach ($request->input('asistencias', []) as $asistencia) {
            $enviadas[$asistencia['alumno_id']] = $asistencia;
        }

        // ! Los dados de baja no entran a la lista.
        $alumnoIds = GrupoAlumno::where('grupo_id', $curso->grupo_id)->activos()->pluck('alumno_id');

        // * Todo o nada: no debe quedar una sesión con la lista a medias.
        $sesion = DB::transaction(function () use ($request, $curso, $alumnoIds, $enviadas) {
            $sesion = SesionClase::create([
                'curso_id' => $curso->id,
                'fecha' => $request->fecha,
                'tema' => $request->tema,
            ]);

            foreach ($alumnoIds as $alumnoId) {
                $estado = EstadoAsistencia::Presente;
                $observacion = null;

                if (isset($enviadas[$alumnoId])) {
                    $estado = EstadoAsistencia::from($enviadas[$alumnoId]['estado']);
                    $observacion = $enviadas[$alumnoId]['observacion'] ?? null;
                }

                $sesion->asistencias()->create([
                    'alumno_id' => $alumnoId,
                    'estado' => $estado,
                    'observacion' => $observacion,
                ]);
            }

            return $sesion;
        });

        $this->cargarLista($sesion);

        return response()->json([
            'message' => 'Sesión registrada.',
            'sesion' => new SesionClaseResource($sesion),
        ], 201);
    }

    /**
     * Modificar la asistencia de una sesión
     *
     * Cambia el tema y el estado u observación de los alumnos que se manden en
     * `asistencias`. Los alumnos que no vengan se quedan como estaban. La fecha
     * no se puede cambiar.
     */
    public function update(ActualizarSesionRequest $request, SesionClase $sesion): JsonResponse
    {
        // * Todo o nada: no debe quedar la lista cambiada a medias.
        DB::transaction(function () use ($request, $sesion) {
            // Si no mandan el tema, se conserva el que ya tenía.
            if ($request->has('tema')) {
                $sesion->update(['tema' => $request->tema]);
            }

            foreach ($request->input('asistencias', []) as $enviada) {
                // El sesion_clase_id evita tocar la lista de otra sesión.
                $sesion->asistencias()
                    ->where('alumno_id', $enviada['alumno_id'])
                    ->update([
                        'estado' => $enviada['estado'],
                        'observacion' => $enviada['observacion'] ?? null,
                    ]);
            }
        });

        $this->cargarLista($sesion);

        return response()->json([
            'message' => 'Asistencia actualizada.',
            'sesion' => new SesionClaseResource($sesion),
        ]);
    }

    /**
     * Carga la lista de asistencia ordenada por el nombre del alumno.
     */
    private function cargarLista(SesionClase $sesion): void
    {
        $sesion->load([
            // El join permite ordenar por el nombre, que está en usuarios.
            'asistencias' => function ($consulta) {
                $consulta->join('usuarios', 'usuarios.id', '=', 'asistencias.alumno_id')
                    ->select('asistencias.*')
                    ->orderBy('usuarios.nombre')
                    ->orderBy('asistencias.id');
            },
            'asistencias.alumno',
        ]);
    }
}

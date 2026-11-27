<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoAsistencia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencias\RegistrarSesionRequest;
use App\Http\Resources\SesionClaseResource;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Models\SesionClase;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

#[Group('Asistencia', weight: 7)]
class SesionClaseController extends Controller
{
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

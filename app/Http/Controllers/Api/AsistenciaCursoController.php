<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoAsistencia;
use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Services\CalculadoraAsistencia;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

#[Group('Asistencia', weight: 7)]
class AsistenciaCursoController extends Controller
{
    /**
     * Consultar el resumen de asistencia de un curso
     *
     * Devuelve el resumen del curso (número de sesiones y promedio del grupo) y,
     * por cada alumno activo del grupo, cuántas veces llegó en cada estado, su
     * porcentaje de asistencia y su historial por sesión.
     *
     * Porcentaje = (presentes + retardos) / (sesiones - justificadas) * 100. Es
     * `null` si el alumno no tiene sesiones que contar.
     *
     * Con `orden=porcentaje` los alumnos salen del porcentaje más bajo al más
     * alto (los que no tienen porcentaje van al final). Por defecto salen por
     * nombre.
     */
    public function index(Request $request, Curso $curso): JsonResponse
    {
        // * El permiso va antes de validar, para no responder 422 a quien no tiene acceso.
        Gate::authorize('consultarAsistencia', $curso);

        $request->validate([
            // nombre (por defecto) o porcentaje, del más bajo al más alto.
            'orden' => ['nullable', Rule::in(['nombre', 'porcentaje'])],
        ]);

        // El historial sale de la sesión más antigua a la más reciente.
        $sesiones = $curso->sesiones()
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        // * Igual que en la lista de asistencia: solo los alumnos activos del grupo.
        $miembros = GrupoAlumno::join('usuarios', 'usuarios.id', '=', 'grupo_alumnos.alumno_id')
            ->select('grupo_alumnos.*')
            ->where('grupo_alumnos.grupo_id', $curso->grupo_id)
            ->activos()
            ->orderBy('usuarios.nombre')
            ->with('alumno')
            ->get();

        // Las asistencias de todo el curso en una sola consulta, agrupadas por alumno y sesión.
        $asistencias = Asistencia::whereIn('sesion_clase_id', $sesiones->pluck('id'))->get();
        $porAlumno = [];

        foreach ($asistencias as $asistencia) {
            $porAlumno[$asistencia->alumno_id][$asistencia->sesion_clase_id] = $asistencia;
        }

        $alumnos = [];
        $porcentajes = [];

        foreach ($miembros as $miembro) {
            $resumen = $this->resumirAlumno($miembro, $sesiones, $porAlumno[$miembro->alumno_id] ?? []);
            $alumnos[] = $resumen;
            $porcentajes[] = $resumen['porcentaje'];
        }

        if ($request->input('orden') === 'porcentaje') {
            $alumnos = $this->ordenarPorPorcentaje($alumnos);
        }

        return response()->json([
            'data' => [
                'curso_id' => $curso->id,
                'total_sesiones' => $sesiones->count(),
                'promedio_grupo' => CalculadoraAsistencia::promedio($porcentajes),
                'alumnos' => $alumnos,
            ],
        ]);
    }

    /**
     * Cuenta los estados de un alumno y arma su historial.
     *
     * Las sesiones en las que el alumno no está en la lista (por ejemplo, llegó
     * al grupo después) no cuentan para él.
     */
    private function resumirAlumno(GrupoAlumno $miembro, $sesiones, array $asistenciasDelAlumno): array
    {
        $presentes = 0;
        $retardos = 0;
        $ausencias = 0;
        $justificadas = 0;
        $historial = [];

        foreach ($sesiones as $sesion) {
            if (! isset($asistenciasDelAlumno[$sesion->id])) {
                continue;
            }

            $asistencia = $asistenciasDelAlumno[$sesion->id];

            if ($asistencia->estado === EstadoAsistencia::Presente) {
                $presentes++;
            } elseif ($asistencia->estado === EstadoAsistencia::Retardo) {
                $retardos++;
            } elseif ($asistencia->estado === EstadoAsistencia::Ausente) {
                $ausencias++;
            } else {
                $justificadas++;
            }

            $historial[] = [
                /** @var int */
                'sesion_id' => $sesion->id,
                'fecha' => $sesion->fecha->format('Y-m-d'),
                /** @var EstadoAsistencia */
                'estado' => $asistencia->estado,
                /** @var string|null */
                'observacion' => $asistencia->observacion,
            ];
        }

        return [
            'alumno_id' => $miembro->alumno_id,
            'numero_cuenta' => $miembro->alumno->numero_cuenta,
            'nombre' => $miembro->alumno->nombre,
            'presentes' => $presentes,
            'retardos' => $retardos,
            'ausencias' => $ausencias,
            'justificadas' => $justificadas,
            'porcentaje' => CalculadoraAsistencia::porcentaje($presentes, $retardos, $ausencias, $justificadas),
            'historial' => $historial,
        ];
    }

    /**
     * Ordena del porcentaje más bajo al más alto, con los null al final.
     */
    private function ordenarPorPorcentaje(array $alumnos): array
    {
        // usort necesita una función que compare dos alumnos; no hay forma más simple de ordenar por un campo.
        usort($alumnos, function (array $a, array $b) {
            if ($a['porcentaje'] === $b['porcentaje']) {
                // Empate: se queda el orden por nombre.
                return strcmp($a['nombre'], $b['nombre']);
            }

            if ($a['porcentaje'] === null) {
                return 1;
            }

            if ($b['porcentaje'] === null) {
                return -1;
            }

            return $a['porcentaje'] <=> $b['porcentaje'];
        });

        return $alumnos;
    }
}

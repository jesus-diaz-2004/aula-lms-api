<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoAsistencia;
use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Curso;
use App\Services\CalculadoraAsistencia;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

#[Group('Asistencia', weight: 7)]
class MiAsistenciaController extends Controller
{
    /**
     * Ver mi asistencia en un curso
     *
     * Para el alumno: devuelve las sesiones del curso, de la más reciente a la
     * más antigua, con su estado en cada una, cuántas veces llegó en cada
     * estado y su porcentaje de asistencia. Solo trae la asistencia de quien
     * hace la petición.
     *
     * Porcentaje = (presentes + retardos) / (sesiones - justificadas) * 100. Es
     * `null` si no hay sesiones que contar.
     */
    public function show(Request $request, Curso $curso): JsonResponse
    {
        Gate::authorize('verMiAsistencia', $curso);

        $alumno = $request->user();

        $sesiones = $curso->sesiones()
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        // ! Siempre filtrado por el alumno que pide: nunca sale la asistencia de otros.
        $asistencias = Asistencia::whereIn('sesion_clase_id', $sesiones->pluck('id'))
            ->where('alumno_id', $alumno->id)
            ->get();

        // Buscable por el id de la sesión.
        $porSesion = [];

        foreach ($asistencias as $asistencia) {
            $porSesion[$asistencia->sesion_clase_id] = $asistencia;
        }

        $resultado = [];
        $presentes = 0;
        $retardos = 0;
        $ausencias = 0;
        $justificadas = 0;

        foreach ($sesiones as $sesion) {
            // * Si no estaba en la lista de esa sesión (llegó después al grupo), no se muestra ni cuenta.
            if (! isset($porSesion[$sesion->id])) {
                continue;
            }

            $asistencia = $porSesion[$sesion->id];

            if ($asistencia->estado === EstadoAsistencia::Presente) {
                $presentes++;
            } elseif ($asistencia->estado === EstadoAsistencia::Retardo) {
                $retardos++;
            } elseif ($asistencia->estado === EstadoAsistencia::Ausente) {
                $ausencias++;
            } else {
                $justificadas++;
            }

            $resultado[] = [
                /** @var int */
                'sesion_id' => $sesion->id,
                'fecha' => $sesion->fecha->format('Y-m-d'),
                /** @var string|null */
                'tema' => $sesion->tema,
                /** @var EstadoAsistencia */
                'estado' => $asistencia->estado,
                /** @var string|null */
                'observacion' => $asistencia->observacion,
            ];
        }

        return response()->json([
            'data' => [
                'curso_id' => $curso->id,
                'presentes' => $presentes,
                'retardos' => $retardos,
                'ausencias' => $ausencias,
                'justificadas' => $justificadas,
                // * La misma regla que ve el docente en el resumen del curso.
                'porcentaje' => CalculadoraAsistencia::porcentaje($presentes, $retardos, $ausencias, $justificadas),
                'sesiones' => $resultado,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Curso;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Asistencia', weight: 7)]
class MiAsistenciaController extends Controller
{
    /**
     * Ver mi asistencia en un curso
     *
     * Para el alumno: devuelve las sesiones del curso, de la más reciente a la
     * más antigua, con su estado en cada una. Solo trae la asistencia de quien
     * hace la petición.
     */
    public function show(Request $request, Curso $curso): JsonResponse
    {
        // TODO: HU-24 tarea 3 aplicar la política de acceso al curso.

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

        foreach ($sesiones as $sesion) {
            // * Si no estaba en la lista de esa sesión (llegó después al grupo), no se muestra.
            if (! isset($porSesion[$sesion->id])) {
                continue;
            }

            $asistencia = $porSesion[$sesion->id];

            $resultado[] = [
                'sesion_id' => $sesion->id,
                'fecha' => $sesion->fecha->format('Y-m-d'),
                'tema' => $sesion->tema,
                // presente, ausente, retardo o justificado.
                'estado' => $asistencia->estado,
                'observacion' => $asistencia->observacion,
            ];
        }

        return response()->json([
            'data' => [
                'curso_id' => $curso->id,
                'sesiones' => $resultado,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\Calificacion;
use App\Models\IntentoExamen;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class MiResultadoController extends Controller
{
    /**
     * Ver mi resultado de un examen
     *
     * Devuelve el puntaje del alumno que hace la petición y el puntaje máximo.
     * El `estado` dice qué mostrar:
     *
     * - `calificado`: la calificación ya está publicada y se ve el puntaje.
     * - `pendiente`: ya envió el examen, pero todavía no hay resultado.
     * - `sin_enviar`: todavía no ha enviado ningún intento.
     *
     * Mientras no esté `calificado`, el puntaje va en `null`. Solo lo ve un
     * alumno activo del grupo (si no, 403).
     */
    public function show(Request $request, Actividad $examen): JsonResponse
    {
        Gate::authorize('verMiCalificacion', $examen->curso);

        // * A un alumno, un examen en borrador se le contesta igual que si no existiera.
        if ($examen->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        $alumnoId = $request->user()->id;

        // ! Solo la publicada: el alumno nunca debe enterarse de un borrador.
        $calificacion = Calificacion::where('actividad_id', $examen->id)
            ->where('alumno_id', $alumnoId)
            ->where('estado', EstadoCalificacion::Publicada)
            ->first();

        $yaEnvio = IntentoExamen::where('actividad_id', $examen->id)
            ->where('alumno_id', $alumnoId)
            ->where('estado', '!=', EstadoIntento::EnCurso)
            ->exists();

        $estado = 'sin_enviar';
        $puntaje = null;
        $comentarios = null;
        $publicadaEn = null;

        if ($calificacion !== null) {
            // * Puede estar calificado sin haberlo presentado: el docente le puso la calificación.
            $estado = 'calificado';
            $puntaje = $calificacion->puntaje;
            $comentarios = $calificacion->comentarios;
            $publicadaEn = $calificacion->publicada_en;
        } elseif ($yaEnvio) {
            $estado = 'pendiente';
        }

        return response()->json([
            'data' => [
                'examen_id' => $examen->id,
                'titulo' => $examen->titulo,
                'estado' => $estado,
                'puntaje' => $puntaje,
                'puntaje_maximo' => $examen->puntaje_maximo,
                'comentarios' => $comentarios,
                'publicada_en' => $publicadaEn,
            ],
        ]);
    }
}

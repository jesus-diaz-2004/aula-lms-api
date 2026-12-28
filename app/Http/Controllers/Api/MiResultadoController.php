<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Http\Resources\PreguntaAlumnoResource;
use App\Models\Actividad;
use App\Models\Calificacion;
use App\Models\IntentoExamen;
use App\Models\Pregunta;
use App\Models\RespuestaExamen;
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
                /** @var int */
                'examen_id' => $examen->id,
                'titulo' => $examen->titulo,
                /** @var 'calificado'|'pendiente'|'sin_enviar' */
                'estado' => $estado,
                /** @var string|null Texto con dos decimales, por ejemplo "8.50". */
                'puntaje' => $puntaje,
                'puntaje_maximo' => $examen->puntaje_maximo,
                'comentarios' => $comentarios,
                'publicada_en' => $publicadaEn,
            ],
        ]);
    }

    /**
     * Revisar mis respuestas de un examen
     *
     * Devuelve las preguntas en orden, cada una con la respuesta del alumno
     * (`null` si no la contestó) y la respuesta correcta. Si hizo varios
     * intentos, muestra el de mayor puntaje.
     *
     * Solo lo ve un alumno activo del grupo, y solo si el docente permitió ver
     * las respuestas (si no, 403). Antes de que cierre el examen responde 422, y
     * si el alumno no tiene un intento calificado, 409.
     */
    public function revision(Request $request, Actividad $examen): JsonResponse
    {
        Gate::authorize('verMiCalificacion', $examen->curso);

        // * A un alumno, un examen en borrador se le contesta igual que si no existiera.
        if ($examen->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        if (! $examen->mostrar_respuestas) {
            abort(403, 'El docente no permitió ver las respuestas de este examen.');
        }

        // ! Antes del cierre, otros alumnos todavía pueden estar contestando.
        if (now()->lessThan($examen->fecha_limite)) {
            abort(422, 'Podrás ver las respuestas cuando cierre el examen.');
        }

        // * El de mayor puntaje es el que cuenta para la calificación. Si hay empate, el primero.
        $intento = IntentoExamen::where('actividad_id', $examen->id)
            ->where('alumno_id', $request->user()->id)
            ->where('estado', EstadoIntento::Calificado)
            ->orderByDesc('puntaje_total')
            ->orderBy('numero')
            ->first();

        if ($intento === null) {
            abort(409, 'Todavía no tienes un intento calificado de este examen.');
        }

        // Las respuestas del alumno, por id de pregunta, para buscarlas rápido.
        $guardadas = [];
        $documento = RespuestaExamen::where('intento_id', $intento->id)->first();

        if ($documento !== null) {
            foreach ($documento->respuestas as $respuesta) {
                $guardadas[$respuesta['pregunta_id']] = $respuesta['respuesta'];
            }
        }

        $preguntas = Pregunta::where('actividad_id', $examen->id)->orderBy('orden')->get();
        $lista = [];

        foreach ($preguntas as $pregunta) {
            $fila = (new PreguntaAlumnoResource($pregunta))->toArray($request);
            $fila['respuesta'] = null;

            // * Se busca con array_key_exists porque false también es una respuesta.
            if (array_key_exists($pregunta->id, $guardadas)) {
                $fila['respuesta'] = $guardadas[$pregunta->id];
            }

            $fila['respuesta_correcta'] = $pregunta->respuesta_correcta;
            $lista[] = $fila;
        }

        return response()->json([
            'data' => [
                /** @var int */
                'examen_id' => $examen->id,
                'titulo' => $examen->titulo,
                // 1 para el primer intento, 2 para el segundo, etc.
                'intento_numero' => $intento->numero,
                /** @var array<int, array{id: string, orden: int, tipo: string, enunciado: string, opciones: array<int, array{id: string, texto: string}>, puntos: float, respuesta: string|bool|null, respuesta_correcta: string|bool}> */
                'preguntas' => $lista,
            ],
        ]);
    }
}

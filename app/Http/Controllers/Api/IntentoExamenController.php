<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Http\Resources\IntentoExamenResource;
use App\Http\Resources\PreguntaAlumnoResource;
use App\Models\Actividad;
use App\Models\IntentoExamen;
use App\Models\Pregunta;
use App\Models\RespuestaExamen;
use App\Services\RelojIntento;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

#[Group('Evaluación', weight: 8)]
class IntentoExamenController extends Controller
{
    /**
     * Iniciar un examen
     *
     * Crea un intento para el alumno que hace la petición y empieza a contar
     * el tiempo con el reloj del servidor. El intento termina al acabarse la
     * duración o al cerrar el examen, lo que pase primero; `expira_en` dice
     * cuándo y `segundos_restantes` cuánto falta.
     */
    public function iniciar(Request $request, Actividad $examen): JsonResponse
    {
        // TODO: HU-39 T7 revisar que sea alumno activo del grupo, la ventana, los intentos disponibles y un solo intento en curso.

        // * A un alumno, un examen en borrador se le contesta igual que si no existiera.
        if ($examen->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        $alumno = $request->user();

        $ultimoNumero = IntentoExamen::where('actividad_id', $examen->id)
            ->where('alumno_id', $alumno->id)
            ->max('numero');

        // El intento y su documento de respuestas se crean juntos: si MongoDB
        // falla, el intento tampoco se guarda.
        $intento = DB::transaction(function () use ($examen, $alumno, $ultimoNumero) {
            $intento = IntentoExamen::create([
                'actividad_id' => $examen->id,
                'alumno_id' => $alumno->id,
                'numero' => $ultimoNumero + 1,
                // * Reloj del servidor: el alumno no puede mandar la hora.
                'iniciado_en' => now(),
                'estado' => EstadoIntento::EnCurso,
            ]);

            // ! intento_id va como número: si va como texto, no se encuentra al buscar.
            RespuestaExamen::create([
                'intento_id' => $intento->id,
                'respuestas' => [],
            ]);

            return $intento;
        });

        $expiraEn = RelojIntento::fijar($intento);

        // Si ya pasó, queda en 0 y no en negativo.
        $segundosRestantes = max(0, (int) now()->diffInSeconds($expiraEn, false));

        return response()->json([
            'message' => 'Examen iniciado.',
            'intento' => new IntentoExamenResource($intento),
            'expira_en' => $expiraEn,
            'segundos_restantes' => $segundosRestantes,
        ], 201);
    }

    /**
     * Ver mi intento
     *
     * Devuelve las preguntas del examen en orden, sin la respuesta correcta,
     * cada una con la respuesta que el alumno ya guardó (o null). También
     * devuelve cuándo termina el intento y cuántos segundos le quedan, para
     * continuar donde iba si salió y volvió. Solo lo ve el alumno del intento.
     */
    public function show(Request $request, IntentoExamen $intento): JsonResponse
    {
        // * A otro usuario se le contesta igual que si el intento no existiera.
        if ($intento->alumno_id !== $request->user()->id) {
            abort(404);
        }

        $examen = $intento->actividad;
        $preguntas = Pregunta::where('actividad_id', $examen->id)->orderBy('orden')->get();

        // Las respuestas guardadas, por id de pregunta, para buscarlas rápido.
        $guardadas = [];
        $documento = RespuestaExamen::where('intento_id', $intento->id)->first();

        if ($documento !== null) {
            foreach ($documento->respuestas as $respuesta) {
                $guardadas[$respuesta['pregunta_id']] = $respuesta['respuesta'];
            }
        }

        $lista = [];
        $contestadas = 0;

        foreach ($preguntas as $pregunta) {
            $fila = (new PreguntaAlumnoResource($pregunta))->toArray($request);
            $fila['respuesta'] = null;

            // * Se busca con array_key_exists porque false también es una respuesta.
            if (array_key_exists($pregunta->id, $guardadas)) {
                $fila['respuesta'] = $guardadas[$pregunta->id];
                $contestadas++;
            }

            $lista[] = $fila;
        }

        // Un intento ya enviado no tiene tiempo restante.
        $expiraEn = RelojIntento::expiraEn($intento);
        $segundosRestantes = 0;

        if ($intento->estado === EstadoIntento::EnCurso) {
            $segundosRestantes = max(0, (int) now()->diffInSeconds($expiraEn, false));
        }

        return response()->json([
            'data' => [
                'intento' => new IntentoExamenResource($intento),
                'examen' => [
                    'id' => $examen->id,
                    'titulo' => $examen->titulo,
                    'instrucciones' => $examen->instrucciones,
                ],
                'expira_en' => $expiraEn,
                'segundos_restantes' => $segundosRestantes,
                'total_preguntas' => count($lista),
                'contestadas' => $contestadas,
                'preguntas' => $lista,
            ],
        ]);
    }
}

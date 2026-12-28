<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Intentos\GuardarRespuestasRequest;
use App\Http\Resources\IntentoExamenResource;
use App\Http\Resources\PreguntaAlumnoResource;
use App\Models\Actividad;
use App\Models\IntentoExamen;
use App\Models\Pregunta;
use App\Models\RespuestaExamen;
use App\Models\Usuario;
use App\Services\EnvioIntento;
use App\Services\RelojIntento;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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
     *
     * Solo lo inicia un alumno activo del grupo (si no, 403). Si el examen
     * todavía no abre o ya cerró, responde 422. Si ya usó todos sus intentos,
     * responde 409. Si tiene un intento en curso, también responde 409 y manda
     * `intento_id` para continuarlo.
     */
    #[Response(409, 'Ya usó todos sus intentos o tiene uno en curso. `intento_id` solo viene en el segundo caso.', type: 'array{message: string, intento_id?: int}')]
    #[Response(422, 'El examen todavía no abre o ya cerró.', type: 'array{message: string}')]
    public function iniciar(Request $request, Actividad $examen): JsonResponse
    {
        Gate::authorize('presentarExamenes', $examen->curso);

        // * A un alumno, un examen en borrador se le contesta igual que si no existiera.
        if ($examen->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        $this->revisarQueEsteAbierto($examen);

        $alumno = $request->user();
        $this->enviarIntentoVencido($examen, $alumno);

        // El intento y su documento de respuestas se crean juntos: si MongoDB
        // falla, el intento tampoco se guarda.
        $intento = DB::transaction(function () use ($examen, $alumno) {
            // lockForUpdate hace esperar al segundo clic si el alumno presiona
            // "Iniciar" dos veces, para que no se creen dos intentos.
            Usuario::whereKey($alumno->id)->lockForUpdate()->first();

            $enCurso = $this->buscarIntentoEnCurso($examen, $alumno);

            if ($enCurso !== null) {
                abort(response()->json([
                    'message' => 'Ya tienes un intento en curso de este examen.',
                    'intento_id' => $enCurso->id,
                ], 409));
            }

            $ultimoNumero = (int) IntentoExamen::where('actividad_id', $examen->id)
                ->where('alumno_id', $alumno->id)
                ->max('numero');

            if ($ultimoNumero >= $examen->intentos_maximos) {
                abort(409, 'Ya usaste todos tus intentos de este examen.');
            }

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
            /** @var int */
            'segundos_restantes' => $segundosRestantes,
        ], 201);
    }

    /**
     * Ver mi intento
     *
     * Devuelve las preguntas del examen en orden, sin la respuesta correcta,
     * cada una con la respuesta que el alumno ya guardó (o null). También
     * devuelve cuándo termina el intento y cuántos segundos le quedan, para
     * continuar donde iba si salió y volvió. Solo lo ve el alumno del intento,
     * mientras siga activo en el grupo (si no, 403).
     */
    public function show(Request $request, IntentoExamen $intento): JsonResponse
    {
        // * A otro usuario se le contesta igual que si el intento no existiera.
        if ($intento->alumno_id !== $request->user()->id) {
            abort(404);
        }

        // ! Si lo dieron de baja del grupo, ya no puede entrar a su examen.
        Gate::authorize('presentarExamenes', $intento->actividad->curso);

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
                /** @var int */
                'segundos_restantes' => $segundosRestantes,
                'total_preguntas' => count($lista),
                'contestadas' => $contestadas,
                /** @var array<int, array{id: string, orden: int, tipo: string, enunciado: string, opciones: array<int, array{id: string, texto: string}>, puntos: float, respuesta: string|bool|null}> */
                'preguntas' => $lista,
            ],
        ]);
    }

    /**
     * Guardar mis respuestas
     *
     * Guarda una o varias respuestas mientras el alumno avanza en el examen. Si
     * la pregunta ya tenía respuesta, la cambia; las que no se mandan se quedan
     * igual. Si el intento ya se envió o se acabó el tiempo, responde 409 y no
     * guarda nada. Si lo dieron de baja del grupo, responde 403.
     */
    #[Response(409, 'El examen ya se envió o se acabó el tiempo.', type: 'array{message: string}')]
    public function guardarRespuestas(GuardarRespuestasRequest $request, IntentoExamen $intento): JsonResponse
    {
        $nuevas = $request->validated('respuestas');

        $contestadas = DB::transaction(function () use ($intento, $nuevas) {
            // lockForUpdate hace esperar a otro guardado del mismo intento, para
            // que dos guardados casi al mismo tiempo no se borren entre sí.
            $intentoActual = IntentoExamen::whereKey($intento->id)->lockForUpdate()->first();

            if ($intentoActual->estado !== EstadoIntento::EnCurso) {
                abort(409, 'Este examen ya se envió: no puedes cambiar tus respuestas.');
            }

            // * Se revisa aquí porque el envío automático puede tardar hasta un minuto.
            if (now()->greaterThanOrEqualTo(RelojIntento::expiraEn($intentoActual))) {
                abort(409, 'Se acabó el tiempo del examen: ya no puedes guardar respuestas.');
            }

            $documento = RespuestaExamen::firstOrNew(['intento_id' => $intentoActual->id]);

            // Se acomodan por id de pregunta para cambiar solo las que se mandaron.
            $porPregunta = [];

            foreach ($documento->respuestas as $guardada) {
                $porPregunta[$guardada['pregunta_id']] = $guardada;
            }

            foreach ($nuevas as $nueva) {
                $porPregunta[$nueva['pregunta_id']] = [
                    'pregunta_id' => $nueva['pregunta_id'],
                    'respuesta' => $nueva['respuesta'],
                ];
            }

            // array_values quita los ids de las llaves: MongoDB debe recibir una lista.
            $documento->respuestas = array_values($porPregunta);
            $documento->save();

            return count($porPregunta);
        });

        $expiraEn = RelojIntento::expiraEn($intento);

        return response()->json([
            'message' => 'Respuestas guardadas.',
            'contestadas' => $contestadas,
            'expira_en' => $expiraEn,
            /** @var int */
            'segundos_restantes' => max(0, (int) now()->diffInSeconds($expiraEn, false)),
        ]);
    }

    /**
     * Enviar mi examen
     *
     * Termina el intento con las respuestas que ya están guardadas; después no
     * se puede cambiar nada. Devuelve cuántas preguntas se contestaron. Si el
     * intento ya se había enviado, responde 409. Si lo dieron de baja del
     * grupo, responde 403.
     */
    public function enviar(Request $request, IntentoExamen $intento): JsonResponse
    {
        // * A otro usuario se le contesta igual que si el intento no existiera.
        if ($intento->alumno_id !== $request->user()->id) {
            abort(404);
        }

        // ! Si lo dieron de baja del grupo, ya no puede entrar a su examen.
        Gate::authorize('presentarExamenes', $intento->actividad->curso);

        $intentoEnviado = EnvioIntento::enviar($intento);

        if ($intentoEnviado === null) {
            abort(409, 'Este examen ya se envió.');
        }

        $contestadas = 0;
        $documento = RespuestaExamen::where('intento_id', $intentoEnviado->id)->first();

        if ($documento !== null) {
            $contestadas = count($documento->respuestas);
        }

        return response()->json([
            'message' => 'Examen enviado.',
            'intento' => new IntentoExamenResource($intentoEnviado),
            'total_preguntas' => Pregunta::where('actividad_id', $intentoEnviado->actividad_id)->count(),
            'contestadas' => $contestadas,
        ]);
    }

    /**
     * El examen solo se puede iniciar entre su apertura y su cierre; si no,
     * responde 422.
     */
    private function revisarQueEsteAbierto(Actividad $examen): void
    {
        $ahora = now();

        if ($ahora->lessThan($examen->abre_en)) {
            abort(422, 'Este examen todavía no abre.');
        }

        if ($ahora->greaterThanOrEqualTo($examen->fecha_limite)) {
            abort(422, 'Este examen ya cerró.');
        }
    }

    /**
     * Envía el intento anterior si ya se le acabó el tiempo. El envío
     * automático puede tardar hasta un minuto, y mientras tanto el alumno no
     * podría iniciar otro.
     */
    private function enviarIntentoVencido(Actividad $examen, Usuario $alumno): void
    {
        $enCurso = $this->buscarIntentoEnCurso($examen, $alumno);

        if ($enCurso === null) {
            return;
        }

        if (now()->greaterThanOrEqualTo(RelojIntento::expiraEn($enCurso))) {
            EnvioIntento::enviar($enCurso);
        }
    }

    private function buscarIntentoEnCurso(Actividad $examen, Usuario $alumno): ?IntentoExamen
    {
        return IntentoExamen::where('actividad_id', $examen->id)
            ->where('alumno_id', $alumno->id)
            ->where('estado', EstadoIntento::EnCurso)
            ->first();
    }
}

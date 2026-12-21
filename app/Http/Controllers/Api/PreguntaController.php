<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Preguntas\GuardarPreguntaRequest;
use App\Http\Requests\Preguntas\ReordenarPreguntasRequest;
use App\Http\Resources\PreguntaResource;
use App\Models\Actividad;
use App\Models\Pregunta;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class PreguntaController extends Controller
{
    /**
     * Listar las preguntas de un examen
     *
     * Devuelve las preguntas en su orden, con la respuesta correcta. Sirve para
     * el editor y la vista previa, por eso solo las ve el docente del curso.
     *
     * `suma_puntos` es la suma de los puntos de todas las preguntas y
     * `puntos_coinciden` dice si es igual al puntaje máximo del examen, como se
     * necesita para publicarlo.
     */
    public function index(Actividad $examen): JsonResponse
    {
        // ! Llevan las respuestas correctas: el alumno nunca debe entrar aquí.
        Gate::authorize('gestionarExamenes', $examen->curso);

        $preguntas = Pregunta::where('actividad_id', $examen->id)->orderBy('orden')->get();
        $suma = $examen->sumaPuntos();

        return response()->json([
            'data' => [
                'examen_id' => $examen->id,
                // Los dos son texto con dos decimales, por ejemplo "10.00".
                'puntaje_maximo' => $examen->puntaje_maximo,
                'suma_puntos' => number_format($suma, 2, '.', ''),
                'puntos_coinciden' => $suma === (float) $examen->puntaje_maximo,
                'preguntas' => PreguntaResource::collection($preguntas),
            ],
        ]);
    }

    /**
     * Agregar una pregunta
     *
     * Con tipo `opcion_multiple` lleva de 2 a 6 opciones, cada una con un id
     * (por ejemplo "a") y su texto, y `respuesta_correcta` es el id de una de
     * ellas. Con tipo `verdadero_falso` no lleva opciones y
     * `respuesta_correcta` es true o false.
     *
     * La pregunta queda al final del examen. Si el examen está publicado o algún
     * alumno ya lo empezó, responde 409.
     */
    public function store(GuardarPreguntaRequest $request, Actividad $examen): JsonResponse
    {
        $motivo = $this->motivoDeBloqueo($examen);

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 409);
        }

        // * Se toma el orden más alto y no el total, porque al borrar preguntas quedan huecos.
        $ordenMayor = Pregunta::where('actividad_id', $examen->id)->max('orden');

        if ($ordenMayor === null) {
            $ordenMayor = 0;
        }

        $pregunta = Pregunta::create([
            'actividad_id' => $examen->id,
            'orden' => $ordenMayor + 1,
            'tipo' => $request->tipo,
            'enunciado' => $request->enunciado,
            'opciones' => $request->opciones,
            'respuesta_correcta' => $request->respuesta_correcta,
            'puntos' => (float) $request->puntos,
        ]);

        return response()->json([
            'message' => 'Pregunta agregada.',
            'pregunta' => new PreguntaResource($pregunta),
        ], 201);
    }

    /**
     * Editar una pregunta
     *
     * Se manda la pregunta completa, con las mismas reglas que al agregarla; se
     * puede cambiar el tipo. El orden no se cambia aquí, sino al reordenar. Si
     * el examen está publicado o algún alumno ya lo empezó, responde 409.
     */
    public function update(GuardarPreguntaRequest $request, Pregunta $pregunta): JsonResponse
    {
        $motivo = $this->motivoDeBloqueo($pregunta->examen());

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 409);
        }

        $pregunta->update([
            'tipo' => $request->tipo,
            'enunciado' => $request->enunciado,
            'opciones' => $request->opciones,
            'respuesta_correcta' => $request->respuesta_correcta,
            'puntos' => (float) $request->puntos,
        ]);

        return response()->json([
            'message' => 'Pregunta actualizada.',
            'pregunta' => new PreguntaResource($pregunta),
        ]);
    }

    /**
     * Reordenar las preguntas de un examen
     *
     * Recibe los ids de todas las preguntas del examen en el orden nuevo: la
     * primera de la lista queda con orden 1. Devuelve las preguntas ya
     * ordenadas. Si el examen está publicado o algún alumno ya lo empezó,
     * responde 409.
     */
    public function reordenar(ReordenarPreguntasRequest $request, Actividad $examen): JsonResponse
    {
        $motivo = $this->motivoDeBloqueo($examen);

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 409);
        }

        $orden = 1;

        foreach ($request->preguntas as $id) {
            // El actividad_id evita tocar una pregunta de otro examen.
            Pregunta::where('id', $id)
                ->where('actividad_id', $examen->id)
                ->update(['orden' => $orden]);

            $orden++;
        }

        $preguntas = Pregunta::where('actividad_id', $examen->id)->orderBy('orden')->get();

        return response()->json([
            'message' => 'Orden actualizado.',
            'preguntas' => PreguntaResource::collection($preguntas),
        ]);
    }

    /**
     * Eliminar una pregunta
     *
     * Si el examen está publicado o algún alumno ya lo empezó, responde 409 y no
     * borra nada.
     */
    public function destroy(Pregunta $pregunta): JsonResponse
    {
        $examen = $pregunta->examen();

        if ($examen === null) {
            abort(404);
        }

        // El permiso va primero, para no decirle a cualquiera si el examen tiene intentos.
        Gate::authorize('gestionarExamenes', $examen->curso);

        $motivo = $this->motivoDeBloqueo($examen);

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 409);
        }

        $pregunta->delete();

        return response()->json([
            'message' => 'Pregunta eliminada.',
        ]);
    }

    /**
     * Dice por qué no se pueden cambiar las preguntas, o null si sí se puede.
     */
    private function motivoDeBloqueo(Actividad $examen): ?string
    {
        // ! Todos los alumnos deben contestar las mismas preguntas.
        // Va primero: con intentos, tampoco se puede regresar a borrador.
        if ($examen->tieneIntentos()) {
            return 'Algún alumno ya empezó el examen: no se pueden cambiar sus preguntas.';
        }

        // * Las reglas se revisan al publicar; un cambio después podría descuadrar los puntos.
        if ($examen->estado === EstadoActividad::Publicada) {
            return 'El examen está publicado: regrésalo a borrador para cambiar sus preguntas.';
        }

        return null;
    }
}

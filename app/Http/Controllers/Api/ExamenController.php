<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\TipoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Examenes\ActualizarExamenRequest;
use App\Http\Requests\Examenes\CambiarEstadoExamenRequest;
use App\Http\Requests\Examenes\RegistrarExamenRequest;
use App\Http\Resources\ExamenResource;
use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Pregunta;
use App\Services\RelojIntento;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class ExamenController extends Controller
{
    /**
     * Registrar un examen
     *
     * Crea un examen en el curso. Se guarda como borrador: los alumnos todavía
     * no lo ven. `abre_en` y `fecha_limite` son la apertura y el cierre, y la
     * duración no puede ser mayor que el tiempo entre las dos.
     *
     * Si no se indica, permite un intento, el alumno ve su resultado hasta que
     * se publique y no puede ver las respuestas.
     */
    public function store(RegistrarExamenRequest $request, Curso $curso): JsonResponse
    {
        $examen = $curso->actividades()->create([
            'tipo' => TipoActividad::Examen,
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'abre_en' => $this->enHoraLocal($request->abre_en),
            'fecha_limite' => $this->enHoraLocal($request->fecha_limite),
            'duracion_minutos' => $request->duracion_minutos,
            'intentos_maximos' => $request->integer('intentos_maximos', 1),
            'resultado_inmediato' => $request->boolean('resultado_inmediato'),
            'mostrar_respuestas' => $request->boolean('mostrar_respuestas'),
        ]);

        return response()->json([
            'message' => 'Examen registrado.',
            'examen' => new ExamenResource($examen),
        ], 201);
    }

    /**
     * Editar un examen
     *
     * Cambia todos los datos del examen. Si algún alumno ya lo empezó, responde
     * 409 al intentar cambiar el rubro, el puntaje máximo o la duración. Si ya
     * tiene calificaciones publicadas, tampoco se pueden cambiar el rubro ni el
     * puntaje. Mientras esté publicado, el puntaje máximo solo se cambia
     * regresándolo antes a borrador. En todos los casos no cambia nada.
     */
    public function update(ActualizarExamenRequest $request, Actividad $examen): JsonResponse
    {
        $cambiaRubro = (int) $request->rubro_id !== $examen->rubro_id;
        // * Se comparan como números: "10" y "10.00" son el mismo puntaje.
        $cambiaPuntaje = (float) $request->puntaje_maximo !== (float) $examen->puntaje_maximo;
        $cambiaDuracion = (int) $request->duracion_minutos !== $examen->duracion_minutos;

        // ! Todos los alumnos deben presentar el examen con las mismas condiciones.
        if (($cambiaRubro || $cambiaPuntaje || $cambiaDuracion) && $examen->tieneIntentos()) {
            return response()->json([
                'message' => 'Algún alumno ya empezó el examen: no se puede cambiar su rubro, su puntaje máximo ni su duración.',
            ], 409);
        }

        // ! Cambiar el rubro o el puntaje alteraría las notas que los alumnos ya ven.
        // Puede haber notas sin intentos: el docente también califica a quien no lo presentó.
        if (($cambiaRubro || $cambiaPuntaje) && $examen->tieneCalificacionesPublicadas()) {
            return response()->json([
                'message' => 'El examen ya tiene calificaciones publicadas: no se puede cambiar su rubro ni su puntaje máximo.',
            ], 409);
        }

        // * Los puntos de las preguntas dejarían de sumar el puntaje máximo.
        if ($cambiaPuntaje && $examen->estado === EstadoActividad::Publicada) {
            return response()->json([
                'message' => 'El examen está publicado: regrésalo a borrador para cambiar su puntaje máximo.',
            ], 409);
        }

        $examen->update([
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'abre_en' => $this->enHoraLocal($request->abre_en),
            'fecha_limite' => $this->enHoraLocal($request->fecha_limite),
            'duracion_minutos' => $request->duracion_minutos,
            'intentos_maximos' => $request->intentos_maximos,
            'resultado_inmediato' => $request->boolean('resultado_inmediato'),
            'mostrar_respuestas' => $request->boolean('mostrar_respuestas'),
        ]);

        // * Si cambió la fecha de cierre, también cambia cuándo termina quien lo está presentando.
        RelojIntento::actualizarDelExamen($examen);

        return response()->json([
            'message' => 'Examen actualizado.',
            'examen' => new ExamenResource($examen),
        ]);
    }

    /**
     * Publicar un examen o regresarlo a borrador
     *
     * Con `publicada` los alumnos del grupo lo ven de inmediato. Para publicarlo,
     * los rubros del curso deben sumar 100%, debe tener al menos una pregunta,
     * los puntos de las preguntas deben sumar su puntaje máximo y su fecha de
     * cierre no debe haber pasado. Si falta algo, responde 422 con todo lo que
     * no se cumple.
     *
     * Con `borrador` vuelve a quedar oculto; si algún alumno ya lo empezó,
     * responde 409. Mandar el estado que ya tiene no cambia nada.
     */
    public function cambiarEstado(CambiarEstadoExamenRequest $request, Actividad $examen): JsonResponse
    {
        $estado = EstadoActividad::from($request->estado);

        // ! Si se ocultara, los alumnos que lo están contestando lo perderían.
        if ($estado === EstadoActividad::Borrador && $examen->tieneIntentos()) {
            return response()->json([
                'message' => 'Algún alumno ya empezó el examen: no se puede regresar a borrador.',
            ], 409);
        }

        // * Se manda el estado final (no "cambiar"): así un doble clic no lo vuelve a ocultar.
        $examen->estado = $estado;
        $examen->save();

        $mensaje = 'Examen regresado a borrador.';

        if ($examen->estado === EstadoActividad::Publicada) {
            $mensaje = 'Examen publicado.';
        }

        return response()->json([
            'message' => $mensaje,
            'examen' => new ExamenResource($examen),
        ]);
    }

    /**
     * Eliminar un examen
     *
     * Borra el examen del curso junto con sus preguntas. Si algún alumno ya lo
     * empezó o ya tiene calificaciones, responde 409 y no borra nada.
     */
    public function destroy(Actividad $examen): JsonResponse
    {
        // El permiso va primero, para no decirle a cualquiera si el examen tiene intentos.
        Gate::authorize('gestionarExamenes', $examen->curso);

        // ! Sin esta revisión, se perdería lo que contestaron los alumnos.
        if ($examen->tieneIntentos()) {
            return response()->json([
                'message' => 'No se puede eliminar un examen que algún alumno ya empezó.',
            ], 409);
        }

        // Puede haber calificaciones sin intentos.
        if ($examen->calificaciones()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un examen que ya tiene calificaciones.',
            ], 409);
        }

        $examen->delete();

        // * MongoDB no las borra solo. Van después: si el examen no se pudo borrar, conserva sus preguntas.
        Pregunta::where('actividad_id', $examen->id)->delete();

        return response()->json([
            'message' => 'Examen eliminado.',
        ]);
    }

    /**
     * Pasa la fecha a la zona de la aplicación antes de guardarla.
     */
    private function enHoraLocal(string $fecha): Carbon
    {
        // ! Laravel guarda la hora sin su zona: una fecha en UTC quedaría con 7 horas de más.
        return Carbon::parse($fecha)->setTimezone(config('app.timezone'));
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\Rol;
use App\Enums\TipoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tareas\ActualizarTareaRequest;
use App\Http\Requests\Tareas\CambiarEstadoTareaRequest;
use App\Http\Requests\Tareas\RegistrarTareaRequest;
use App\Http\Resources\ActividadResource;
use App\Http\Resources\TareaResource;
use App\Models\Actividad;
use App\Models\Curso;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

#[Group('Evaluación', weight: 8)]
class TareaController extends Controller
{
    /**
     * Listar las actividades de un curso
     *
     * Devuelve las tareas y los exámenes juntos, ordenados por fecha límite, de
     * la más cercana a la más lejana. `tipo` dice si es tarea o examen. En un
     * examen, `abre_en` y `fecha_limite` son su apertura y su cierre, y
     * `duracion_minutos`, el tiempo para contestarlo.
     *
     * Con `filtro=proximas` solo salen las que todavía no vencen y con
     * `filtro=vencidas`, las que ya vencieron. El docente y el administrador
     * ven también los borradores (su `estado` lo indica).
     *
     * El alumno solo ve las publicadas, y en cada una su propio estado en
     * `mi_estado`: pendiente, en_curso (examen empezado sin enviar), entregada,
     * tardia (solo tareas) o calificada.
     *
     * @response array{data: ActividadResource[]}
     */
    public function index(Request $request, Curso $curso): JsonResponse
    {
        // * Las ve quien puede entrar al curso: su docente, sus alumnos activos y el administrador.
        Gate::authorize('view', $curso);

        $request->validate([
            // proximas (todavía no vencen) o vencidas. Sin filtro salen todas.
            'filtro' => ['nullable', Rule::in(['proximas', 'vencidas'])],
        ], [
            'filtro.in' => 'El filtro debe ser proximas o vencidas.',
        ]);

        $consulta = $curso->actividades()
            // Se trae el rubro de todas las actividades en una sola consulta.
            ->with('rubro');

        // ! El alumno nunca debe recibir un borrador. El docente y el administrador ven todo.
        if ($request->user()->rol === Rol::Alumno) {
            $consulta->where('estado', EstadoActividad::Publicada);

            // ! Solo se carga la entrega de este alumno, nunca las de sus compañeros.
            $consulta->with(['entregas' => function ($entregas) use ($request) {
                $entregas->where('alumno_id', $request->user()->id);
            }]);

            // ! Lo mismo con sus intentos en los exámenes.
            $consulta->with(['intentos' => function ($intentos) use ($request) {
                $intentos->where('alumno_id', $request->user()->id);
            }]);

            // ! Solo su propia calificación y solo si está publicada: un borrador nunca se deja ver.
            $consulta->with(['calificaciones' => function ($calificaciones) use ($request) {
                $calificaciones->where('alumno_id', $request->user()->id)
                    ->where('estado', EstadoCalificacion::Publicada);
            }]);
        }

        if ($request->filtro === 'proximas') {
            $consulta->where('fecha_limite', '>=', now());
        }

        if ($request->filtro === 'vencidas') {
            $consulta->where('fecha_limite', '<', now());
        }

        // * Si dos vencen al mismo tiempo, sale primero la que se creó antes.
        $actividades = $consulta->orderBy('fecha_limite')->orderBy('id')->get();

        return response()->json([
            'data' => ActividadResource::collection($actividades),
        ]);
    }

    /**
     * Ver una tarea
     *
     * Devuelve los datos de la tarea con su rubro. La puede ver quien puede
     * entrar a su curso. Si un alumno pide una tarea que no está publicada,
     * responde 404.
     */
    public function show(Request $request, Actividad $tarea): JsonResponse
    {
        Gate::authorize('view', $tarea->curso);

        // * Al alumno se le contesta igual que si no existiera, como en el listado.
        $esAlumno = $request->user()->rol === Rol::Alumno;

        if ($esAlumno && $tarea->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        $tarea->load('rubro');

        return response()->json([
            'data' => new TareaResource($tarea),
        ]);
    }

    /**
     * Registrar una tarea
     *
     * Crea una tarea en el curso. Se guarda como borrador: los alumnos
     * todavía no la ven. Si no se indica, no acepta entregas tardías.
     * `seccion_id` es opcional y dice en qué unidad del curso se muestra.
     */
    public function store(RegistrarTareaRequest $request, Curso $curso): JsonResponse
    {
        $tarea = $curso->actividades()->create([
            'tipo' => TipoActividad::Tarea,
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'seccion_id' => $request->seccion_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'fecha_limite' => $this->enHoraLocal($request->fecha_limite),
            'acepta_tardias' => $request->boolean('acepta_tardias'),
        ]);

        // Se vuelve a leer para que el JSON lleve el estado que puso la base de datos.
        $tarea->refresh();

        return response()->json([
            'message' => 'Tarea registrada.',
            'tarea' => new TareaResource($tarea),
        ], 201);
    }

    /**
     * Editar una tarea
     *
     * Cambia el título, las instrucciones, el rubro, el puntaje máximo, la
     * fecha límite y si acepta entregas tardías. Si la tarea ya tiene
     * calificaciones publicadas, responde 409 al intentar cambiar el rubro o
     * el puntaje máximo, y no cambia nada.
     *
     * `seccion_id` cambia la unidad donde se muestra: si no se manda, la tarea
     * se queda en la que está, y con null queda sin unidad.
     */
    public function update(ActualizarTareaRequest $request, Actividad $tarea): JsonResponse
    {
        // ! Cambiar el rubro o el puntaje alteraría las notas que los alumnos ya ven.
        if ($tarea->tieneCalificacionesPublicadas()) {
            $cambiaRubro = (int) $request->rubro_id !== $tarea->rubro_id;
            // * Se comparan como números: "10" y "10.00" son el mismo puntaje.
            $cambiaPuntaje = (float) $request->puntaje_maximo !== (float) $tarea->puntaje_maximo;

            if ($cambiaRubro || $cambiaPuntaje) {
                return response()->json([
                    'message' => 'La tarea ya tiene calificaciones publicadas: no se puede cambiar su rubro ni su puntaje máximo.',
                ], 409);
            }
        }

        // * Si no viene, no se toca: así quien no conoce este campo no saca la tarea de su unidad.
        if ($request->has('seccion_id')) {
            $tarea->seccion_id = $request->seccion_id;
        }

        $tarea->update([
            'titulo' => $request->titulo,
            'instrucciones' => $request->instrucciones,
            'rubro_id' => $request->rubro_id,
            'puntaje_maximo' => $request->puntaje_maximo,
            'fecha_limite' => $this->enHoraLocal($request->fecha_limite),
            'acepta_tardias' => $request->boolean('acepta_tardias'),
        ]);

        return response()->json([
            'message' => 'Tarea actualizada.',
            'tarea' => new TareaResource($tarea),
        ]);
    }

    /**
     * Publicar una tarea o regresarla a borrador
     *
     * Con `publicada` los alumnos del grupo la ven de inmediato; con
     * `borrador` vuelve a quedar oculta y solo la ven el docente y el
     * administrador. Mandar el estado que ya tiene no cambia nada.
     * Regresar a borrador conserva las entregas que ya existan.
     */
    public function cambiarEstado(CambiarEstadoTareaRequest $request, Actividad $tarea): JsonResponse
    {
        // * Se manda el estado final (no "cambiar"): así un doble clic no la vuelve a ocultar.
        // ! Solo se cambia el estado: al regresar a borrador no se borran las entregas.
        $tarea->estado = EstadoActividad::from($request->estado);
        $tarea->save();

        $mensaje = 'Tarea regresada a borrador.';

        if ($tarea->estado === EstadoActividad::Publicada) {
            $mensaje = 'Tarea publicada.';
        }

        return response()->json([
            'message' => $mensaje,
            'tarea' => new TareaResource($tarea),
        ]);
    }

    /**
     * Eliminar una tarea
     *
     * Borra la tarea del curso. Si algún alumno ya la entregó, responde 409 y
     * no borra nada.
     */
    public function destroy(Actividad $tarea): JsonResponse
    {
        // El permiso va primero, para no decirle a cualquiera si la tarea tiene entregas.
        Gate::authorize('gestionarTareas', $tarea->curso);

        // ! Sin esta revisión, se perderían los trabajos que entregaron los alumnos.
        if ($tarea->tieneEntregas()) {
            return response()->json([
                'message' => 'No se puede eliminar una tarea que ya tiene entregas.',
            ], 409);
        }

        // Puede haber calificaciones sin entregas: el docente también califica a quien no entregó.
        if ($tarea->calificaciones()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una tarea que ya tiene calificaciones.',
            ], 409);
        }

        $tarea->delete();

        return response()->json([
            'message' => 'Tarea eliminada.',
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

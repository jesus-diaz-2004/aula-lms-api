<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCalificacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calificaciones\CambiarEstadoCalificacionRequest;
use App\Http\Requests\Calificaciones\GuardarCalificacionRequest;
use App\Http\Resources\CalificacionResource;
use App\Models\Actividad;
use App\Models\Bitacora;
use App\Models\Calificacion;
use App\Models\Entrega;
use App\Models\GrupoAlumno;
use App\Models\Usuario;
use App\Services\MiCalificacionCache;
use App\Services\MisPendientesCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class CalificacionController extends Controller
{
    /**
     * Calificar a un alumno
     *
     * Guarda el puntaje y los comentarios (opcionales) del alumno en la
     * actividad. La primera vez se crea como borrador, que el alumno no ve; si
     * ya tenía calificación, se cambia. También se puede calificar a quien no
     * entregó. Solo lo hace el docente del curso. Si el alumno no está activo
     * en el grupo, responde 404.
     *
     * Si la calificación ya estaba publicada, el cambio se aplica de inmediato
     * y queda en la bitácora.
     */
    public function update(GuardarCalificacionRequest $request, Actividad $actividad, Usuario $alumno): JsonResponse
    {
        $esDelGrupo = GrupoAlumno::activos()
            ->where('grupo_id', $actividad->curso->grupo_id)
            ->where('alumno_id', $alumno->id)
            ->exists();

        if (! $esDelGrupo) {
            abort(404);
        }

        // Si el alumno no entregó, la calificación se guarda sin entrega.
        $entregaId = Entrega::where('actividad_id', $actividad->id)
            ->where('alumno_id', $alumno->id)
            ->value('id');

        // * El cambio y su registro en la bitácora se guardan juntos: o los dos o ninguno.
        $calificacion = DB::transaction(function () use ($request, $actividad, $alumno, $entregaId) {
            // lockForUpdate hace esperar a otro cambio de la misma calificación,
            // para que la bitácora guarde el valor anterior correcto.
            $anterior = Calificacion::where('actividad_id', $actividad->id)
                ->where('alumno_id', $alumno->id)
                ->lockForUpdate()
                ->first();

            // * El estado no se toca: una calificación publicada sigue publicada.
            $calificacion = Calificacion::updateOrCreate([
                'actividad_id' => $actividad->id,
                'alumno_id' => $alumno->id,
            ], [
                'entrega_id' => $entregaId,
                'puntaje' => $request->puntaje,
                'comentarios' => $request->comentarios,
                'calificada_por' => $request->user()->id,
            ]);

            // Los borradores no se registran: el alumno todavía no los ve.
            if ($anterior !== null && $anterior->estado === EstadoCalificacion::Publicada) {
                $this->registrarCambio($request->user(), $anterior, $calificacion);
            }

            return $calificacion;
        });

        return response()->json([
            'message' => 'Calificación guardada.',
            'calificacion' => new CalificacionResource($calificacion),
        ]);
    }

    /**
     * Publicar las calificaciones de una actividad
     *
     * Publica de una vez todos los borradores de la actividad, para que los
     * alumnos los vean al mismo tiempo. Las que ya estaban publicadas no
     * cambian. Solo lo hace el docente del curso.
     *
     * Si un borrador quedó por encima del puntaje máximo actual de la
     * actividad, no se publica: sigue en borrador hasta que se corrija.
     *
     * Responde con un resumen: cuántas se publicaron (`publicadas`), cuántas
     * quedaron en borrador por el rango (`fuera_de_rango`) y cuántos alumnos
     * activos del grupo todavía no tienen calificación (`sin_calificar`).
     */
    public function publicar(Request $request, Actividad $actividad): JsonResponse
    {
        Gate::authorize('calificar', $actividad->curso);

        // * Un borrador no bloquea el puntaje máximo: pudo bajar después de calificar.
        $fueraDeRango = $actividad->calificaciones()
            ->where('estado', EstadoCalificacion::Borrador)
            ->where('puntaje', '>', $actividad->puntaje_maximo)
            ->count();

        // Se actualizan todas en una sola consulta; por eso se usa ->value.
        $publicadas = $actividad->calificaciones()
            ->where('estado', EstadoCalificacion::Borrador)
            ->where('puntaje', '<=', $actividad->puntaje_maximo)
            ->update([
                'estado' => EstadoCalificacion::Publicada->value,
                'publicada_en' => now(),
            ]);

        // ! Un cambio masivo no borra la caché solo: sin esto, el alumno no vería su calificación nueva.
        MiCalificacionCache::olvidarCurso($actividad->curso_id);
        MisPendientesCache::olvidarAlumnosDelGrupo($actividad->curso->grupo_id);

        // * Sin calificar: alumnos activos del grupo que no tienen calificación, ni en borrador.
        $sinCalificar = GrupoAlumno::activos()
            ->where('grupo_id', $actividad->curso->grupo_id)
            ->whereNotIn('alumno_id', $actividad->calificaciones()->select('alumno_id'))
            ->count();

        return response()->json([
            'message' => 'Calificaciones publicadas.',
            'publicadas' => $publicadas,
            'fuera_de_rango' => $fueraDeRango,
            'sin_calificar' => $sinCalificar,
        ]);
    }

    /**
     * Publicar o regresar a borrador la calificación de un alumno
     *
     * Con `publicada`, el alumno ya puede ver su calificación. Con `borrador`,
     * deja de verla. Solo lo hace el docente del curso. Si el alumno no tiene
     * calificación en la actividad, responde 404.
     *
     * No se publica si la calificación quedó por encima del puntaje máximo
     * actual de la actividad. Regresar a borrador una publicada queda en la
     * bitácora.
     */
    public function cambiarEstado(CambiarEstadoCalificacionRequest $request, Actividad $actividad, Usuario $alumno): JsonResponse
    {
        $nuevoEstado = EstadoCalificacion::from($request->estado);

        // * El cambio y su registro en la bitácora se guardan juntos: o los dos o ninguno.
        $calificacion = DB::transaction(function () use ($request, $actividad, $alumno, $nuevoEstado) {
            // lockForUpdate hace esperar a otro cambio de la misma calificación,
            // para que la bitácora guarde el estado anterior correcto.
            $calificacion = Calificacion::where('actividad_id', $actividad->id)
                ->where('alumno_id', $alumno->id)
                ->lockForUpdate()
                ->first();

            if ($calificacion === null) {
                abort(response()->json([
                    'message' => 'El alumno no tiene calificación en esta actividad.',
                ], 404));
            }

            // * Si ya estaba en ese estado no se toca, así se conserva su fecha de publicación.
            if ($calificacion->estado === $nuevoEstado) {
                return $calificacion;
            }

            // Un borrador no tiene fecha de publicación.
            $publicadaEnAntes = null;

            if ($calificacion->publicada_en !== null) {
                $publicadaEnAntes = $calificacion->publicada_en->toIso8601String();
            }

            $antes = [
                'estado' => $calificacion->estado->value,
                'publicada_en' => $publicadaEnAntes,
            ];

            $calificacion->estado = $nuevoEstado;

            if ($nuevoEstado === EstadoCalificacion::Publicada) {
                $calificacion->publicada_en = now();
            } else {
                $calificacion->publicada_en = null;
            }

            $calificacion->save();

            // * Solo se registra el regreso a borrador: el alumno deja de ver una calificación que ya vio.
            if ($nuevoEstado === EstadoCalificacion::Borrador) {
                $despues = [
                    'estado' => $calificacion->estado->value,
                    'publicada_en' => null,
                ];

                Bitacora::registrarCalificacion(
                    $request->user(),
                    Bitacora::CALIFICACION_REGRESADA_A_BORRADOR,
                    $calificacion,
                    $antes,
                    $despues,
                );
            }

            return $calificacion;
        });

        return response()->json([
            'message' => 'Estado de la calificación actualizado.',
            'calificacion' => new CalificacionResource($calificacion),
        ]);
    }

    /**
     * Guarda en la bitácora el puntaje y los comentarios de antes y después.
     */
    private function registrarCambio(Usuario $docente, Calificacion $anterior, Calificacion $nueva): void
    {
        $antes = [
            'puntaje' => $anterior->puntaje,
            'comentarios' => $anterior->comentarios,
        ];
        $despues = [
            'puntaje' => $nueva->puntaje,
            'comentarios' => $nueva->comentarios,
        ];

        // Si guardó lo mismo que ya había, no hay nada que registrar.
        if ($antes === $despues) {
            return;
        }

        Bitacora::registrarCalificacion($docente, Bitacora::CALIFICACION_MODIFICADA, $nueva, $antes, $despues);
    }
}

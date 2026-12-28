<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Services\MisPendientesCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class MisPendientesController extends Controller
{
    /**
     * Ver mis pendientes
     *
     * Para el alumno: devuelve las tareas y los exámenes publicados de todos
     * sus cursos que aún no ha entregado, ordenados por fecha límite. `tipo`
     * dice si es tarea o examen.
     *
     * En `proximas` van los que todavía no vencen y en `vencidas`, las tareas
     * que ya vencieron pero aceptan entregas tardías. Un examen sale desde que
     * se publica, aunque todavía no abra (ver `abre_en`), y deja de salir
     * cuando el alumno lo envía o cuando cierra.
     *
     * Si el alumno no está activo en ningún grupo, las dos listas van vacías.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('verMisPendientes', Curso::class);

        $alumnoId = $request->user()->id;

        // * Se guarda en Redis; MisPendientesCache la borra cuando algo cambia.
        $actividades = Cache::remember(MisPendientesCache::clave($alumnoId), now()->addHour(), function () use ($alumnoId) {
            return $this->buscarSinEntregar($alumnoId);
        });

        // ! Se separan después de leer la caché: una actividad puede vencer mientras está guardada.
        // * Se usa la misma hora para todas.
        $ahora = now();
        $proximas = [];
        $vencidas = [];

        foreach ($actividades as $actividad) {
            if (Carbon::parse($actividad['fecha_limite']) >= $ahora) {
                $proximas[] = $actividad;
            } elseif ($actividad['acepta_tardias']) {
                // Un examen nunca acepta tardías: al cerrar ya no se puede presentar.
                $vencidas[] = $actividad;
            }
        }

        return response()->json([
            'data' => [
                /** @var array<int, array{id: int, tipo: string, titulo: string, abre_en: string|null, fecha_limite: string, duracion_minutos: int|null, acepta_tardias: bool, puntaje_maximo: string, curso: array{id: int, materia: string}}> */
                'proximas' => $proximas,
                /** @var array<int, array{id: int, tipo: string, titulo: string, abre_en: string|null, fecha_limite: string, duracion_minutos: int|null, acepta_tardias: bool, puntaje_maximo: string, curso: array{id: int, materia: string}}> */
                'vencidas' => $vencidas,
            ],
        ]);
    }

    /**
     * Busca las tareas y los exámenes publicados de los cursos del alumno que no
     * ha entregado.
     *
     * ! Solo lleva textos, números y listas: es lo que se puede guardar en la caché.
     * * Si cambia algún campo, actualiza también los tipos de `proximas` y `vencidas`:
     * la documentación no puede ver lo que sale de la caché.
     */
    private function buscarSinEntregar(int $alumnoId): array
    {
        // ! Solo el grupo donde está activo: un alumno dado de baja no ve nada.
        $grupos = GrupoAlumno::activos()
            ->where('alumno_id', $alumnoId)
            ->select('grupo_id');

        $cursos = Curso::whereIn('grupo_id', $grupos)->select('id');

        // * $grupos y $cursos van dentro de esta consulta: las actividades de todos los cursos salen en una sola.
        $actividades = Actividad::whereIn('curso_id', $cursos)
            ->where('estado', EstadoActividad::Publicada)
            ->whereDoesntHave('entregas', function ($entregas) use ($alumnoId) {
                $entregas->where('alumno_id', $alumnoId);
            })
            // * Un examen a medias sigue pendiente; uno ya enviado, no.
            ->whereDoesntHave('intentos', function ($intentos) use ($alumnoId) {
                $intentos->where('alumno_id', $alumnoId)
                    ->where('estado', '!=', EstadoIntento::EnCurso);
            })
            // Si ya ve su calificación, no es un pendiente aunque no haya entregado.
            ->whereDoesntHave('calificaciones', function ($calificaciones) use ($alumnoId) {
                $calificaciones->where('alumno_id', $alumnoId)
                    ->where('estado', EstadoCalificacion::Publicada);
            })
            ->with('curso.materia')
            ->orderBy('fecha_limite')
            ->orderBy('id')
            ->get();

        $lista = [];

        foreach ($actividades as $actividad) {
            // Solo los exámenes tienen fecha de apertura.
            $abreEn = null;

            if ($actividad->abre_en !== null) {
                $abreEn = $actividad->abre_en->toJSON();
            }

            $lista[] = [
                'id' => $actividad->id,
                // tarea o examen.
                'tipo' => $actividad->tipo->value,
                'titulo' => $actividad->titulo,
                // La apertura y la duración van en null en las tareas.
                'abre_en' => $abreEn,
                // En un examen es la fecha de cierre.
                'fecha_limite' => $actividad->fecha_limite->toJSON(),
                'duracion_minutos' => $actividad->duracion_minutos,
                'acepta_tardias' => $actividad->acepta_tardias,
                'puntaje_maximo' => $actividad->puntaje_maximo,
                'curso' => [
                    'id' => $actividad->curso->id,
                    'materia' => $actividad->curso->materia->nombre,
                ],
            ];
        }

        return $lista;
    }
}

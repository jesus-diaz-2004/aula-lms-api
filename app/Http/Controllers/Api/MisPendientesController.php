<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Enums\TipoActividad;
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
     * Para el alumno: devuelve las tareas publicadas de todos sus cursos que
     * aún no ha entregado, ordenadas por fecha límite. En `proximas` van las
     * que todavía no vencen y en `vencidas`, las que ya vencieron pero aceptan
     * entregas tardías. Las vencidas que no las aceptan no salen.
     *
     * Si el alumno no está activo en ningún grupo, las dos listas van vacías.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('verMisPendientes', Curso::class);

        $alumnoId = $request->user()->id;

        // * Se guarda en Redis; MisPendientesCache la borra cuando algo cambia.
        $tareas = Cache::remember(MisPendientesCache::clave($alumnoId), now()->addHour(), function () use ($alumnoId) {
            return $this->buscarTareasSinEntregar($alumnoId);
        });

        // ! Se separan después de leer la caché: una tarea puede vencer mientras está guardada.
        // * Se usa la misma hora para todas las tareas.
        $ahora = now();
        $proximas = [];
        $vencidas = [];

        foreach ($tareas as $tarea) {
            if (Carbon::parse($tarea['fecha_limite']) >= $ahora) {
                $proximas[] = $tarea;
            } elseif ($tarea['acepta_tardias']) {
                $vencidas[] = $tarea;
            }
        }

        return response()->json([
            'data' => [
                'proximas' => $proximas,
                'vencidas' => $vencidas,
            ],
        ]);
    }

    /**
     * Busca las tareas publicadas de los cursos del alumno que no ha entregado.
     *
     * ! Solo lleva textos, números y listas: es lo que se puede guardar en la caché.
     */
    private function buscarTareasSinEntregar(int $alumnoId): array
    {
        // ! Solo el grupo donde está activo: un alumno dado de baja no ve nada.
        $grupos = GrupoAlumno::activos()
            ->where('alumno_id', $alumnoId)
            ->select('grupo_id');

        $cursos = Curso::whereIn('grupo_id', $grupos)->select('id');

        // * $grupos y $cursos van dentro de esta consulta: las tareas de todos los cursos salen en una sola.
        $tareas = Actividad::whereIn('curso_id', $cursos)
            ->where('tipo', TipoActividad::Tarea)
            ->where('estado', EstadoActividad::Publicada)
            ->whereDoesntHave('entregas', function ($entregas) use ($alumnoId) {
                $entregas->where('alumno_id', $alumnoId);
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

        foreach ($tareas as $tarea) {
            $lista[] = [
                'id' => $tarea->id,
                'titulo' => $tarea->titulo,
                'fecha_limite' => $tarea->fecha_limite->toJSON(),
                'acepta_tardias' => $tarea->acepta_tardias,
                'puntaje_maximo' => $tarea->puntaje_maximo,
                'curso' => [
                    'id' => $tarea->curso->id,
                    'materia' => $tarea->curso->materia->nombre,
                ],
            ];
        }

        return $lista;
    }
}

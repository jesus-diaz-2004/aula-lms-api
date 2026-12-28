<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calificaciones\ConsultarCalificacionesCursoRequest;
use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Services\CalculadoraCalificaciones;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Evaluación', weight: 8)]
class CursoCalificacionController extends Controller
{
    /**
     * Ver las calificaciones del grupo
     *
     * Devuelve los datos para armar la tabla del curso: sus rubros, sus
     * actividades publicadas y, por cada alumno activo, su calificación en cada
     * actividad, en cada rubro y en el curso. La ven el docente del curso y el
     * administrador.
     *
     * El `estado` de cada calificación es `sin_calificar`, `borrador` o
     * `publicada`. Los borradores se muestran, pero no cuentan: las
     * calificaciones por rubro y del curso son las mismas que ve el alumno, de
     * 0 a 10 y cortadas a dos decimales sin redondear. En `null` significa sin
     * calificaciones aún.
     *
     * Acepta en la URL: buscar (parte del número de cuenta o del nombre) y
     * orden. Con `orden=calificacion` salen de la más baja a la más alta, y al
     * final los que no tienen. Por defecto salen por nombre.
     */
    public function index(ConsultarCalificacionesCursoRequest $request, Curso $curso): JsonResponse
    {
        $rubros = $curso->rubros()->orderBy('id')->get();

        // * Las mismas actividades y en el mismo orden que ve el alumno.
        $actividades = $curso->actividades()
            ->where('estado', EstadoActividad::Publicada)
            ->orderBy('fecha_limite')
            ->orderBy('id')
            ->get();

        // * Las calificaciones de todo el grupo en una sola consulta, y no una por alumno.
        $calificaciones = Calificacion::whereIn('actividad_id', $actividades->pluck('id'))->get();
        $porAlumno = [];

        foreach ($calificaciones as $calificacion) {
            $porAlumno[$calificacion->alumno_id][$calificacion->actividad_id] = $calificacion;
        }

        $alumnos = [];

        foreach ($this->buscarAlumnos($curso, $request->buscar) as $miembro) {
            $susCalificaciones = $porAlumno[$miembro->alumno_id] ?? [];
            $resumen = CalculadoraCalificaciones::resumen($rubros, $actividades, $susCalificaciones);

            $alumnos[] = [
                /** @var int */
                'alumno_id' => $miembro->alumno_id,
                'numero_cuenta' => $miembro->alumno->numero_cuenta,
                'nombre' => $miembro->alumno->nombre,
                'calificacion' => $resumen['calificacion'],
                'tipo' => $resumen['tipo'],
                'rubros' => $resumen['rubros'],
                'actividades' => $this->calificacionPorActividad($actividades, $susCalificaciones),
            ];
        }

        if ($request->orden === 'calificacion') {
            $alumnos = $this->ordenarPorCalificacion($alumnos);
        }

        // Los encabezados de la tabla: salen aunque no haya alumnos.
        $listaRubros = [];

        foreach ($rubros as $rubro) {
            $listaRubros[] = [
                /** @var int */
                'id' => $rubro->id,
                'nombre' => $rubro->nombre,
                /** @var int */
                'porcentaje' => $rubro->porcentaje,
            ];
        }

        $listaActividades = [];

        foreach ($actividades as $actividad) {
            $listaActividades[] = [
                /** @var int */
                'id' => $actividad->id,
                /** @var int */
                'rubro_id' => $actividad->rubro_id,
                // tarea o examen.
                'tipo' => $actividad->tipo->value,
                'titulo' => $actividad->titulo,
                'puntaje_maximo' => $actividad->puntaje_maximo,
            ];
        }

        return response()->json([
            'data' => [
                'curso_id' => $curso->id,
                'rubros' => $listaRubros,
                'actividades' => $listaActividades,
                'alumnos' => $alumnos,
            ],
        ]);
    }

    /**
     * Los alumnos activos del grupo, ordenados por nombre.
     */
    private function buscarAlumnos(Curso $curso, ?string $buscar)
    {
        // El join permite buscar y ordenar por los datos del alumno.
        // ! Los dados de baja no son alumnos del curso.
        $consulta = GrupoAlumno::query()
            ->join('usuarios', 'usuarios.id', '=', 'grupo_alumnos.alumno_id')
            ->select('grupo_alumnos.*')
            ->where('grupo_alumnos.grupo_id', $curso->grupo_id)
            ->activos()
            ->with('alumno');

        if ($buscar !== null) {
            $texto = '%'.$buscar.'%';

            $consulta->where(function ($condicion) use ($texto) {
                $condicion->whereLike('usuarios.numero_cuenta', $texto)
                    ->orWhereLike('usuarios.nombre', $texto);
            });
        }

        return $consulta->orderBy('usuarios.nombre')
            ->orderBy('grupo_alumnos.id')
            ->get();
    }

    /**
     * La fila de un alumno: una calificación por cada actividad, en el mismo
     * orden que los encabezados.
     */
    private function calificacionPorActividad($actividades, array $calificaciones): array
    {
        $fila = [];

        foreach ($actividades as $actividad) {
            $estado = 'sin_calificar';
            $puntaje = null;

            if (isset($calificaciones[$actividad->id])) {
                $estado = $calificaciones[$actividad->id]->estado->value;
                $puntaje = $calificaciones[$actividad->id]->puntaje;
            }

            $fila[] = [
                /** @var int */
                'actividad_id' => $actividad->id,
                /** @var 'sin_calificar'|'borrador'|'publicada' */
                'estado' => $estado,
                /** @var string|null */
                'puntaje' => $puntaje,
            ];
        }

        return $fila;
    }

    /**
     * Ordena de la calificación más baja a la más alta, con los null al final.
     * En un empate se queda el orden por nombre que ya traían.
     */
    private function ordenarPorCalificacion(array $alumnos): array
    {
        // usort necesita una función que compare dos alumnos; no hay forma más simple de ordenar por un campo.
        usort($alumnos, function (array $a, array $b) {
            if ($a['calificacion'] === $b['calificacion']) {
                return 0;
            }

            if ($a['calificacion'] === null) {
                return 1;
            }

            if ($b['calificacion'] === null) {
                return -1;
            }

            return $a['calificacion'] <=> $b['calificacion'];
        });

        return $alumnos;
    }
}

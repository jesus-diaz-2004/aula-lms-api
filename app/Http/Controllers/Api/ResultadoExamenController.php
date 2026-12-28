<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Examenes\ConsultarResultadosExamenRequest;
use App\Http\Resources\CalificacionResource;
use App\Models\Actividad;
use App\Models\GrupoAlumno;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Evaluación', weight: 8)]
class ResultadoExamenController extends Controller
{
    /**
     * Ver los resultados de un examen
     *
     * Devuelve a todos los alumnos activos del grupo, ordenados por nombre, con
     * su estado: sin_presentar, en_curso, enviado o calificado. Si hizo varios
     * intentos, es el estado del último. También lleva cuántos intentos usó y su
     * calificación, aunque siga en borrador.
     *
     * Acepta en la URL: estado y buscar (parte del número de cuenta o del
     * nombre). El resumen siempre cuenta al grupo completo, aunque se use un
     * filtro; su promedio y sus calificaciones más alta y más baja incluyen los
     * borradores, y van en `null` si nadie tiene calificación. Solo los ven el
     * docente del curso y el administrador.
     */
    public function index(ConsultarResultadosExamenRequest $request, Actividad $examen): JsonResponse
    {
        // El join permite ordenar por el nombre del alumno.
        // ! Los dados de baja no son alumnos del curso.
        $miembros = GrupoAlumno::query()
            ->join('usuarios', 'usuarios.id', '=', 'grupo_alumnos.alumno_id')
            ->select('grupo_alumnos.*')
            ->where('grupo_alumnos.grupo_id', $examen->curso->grupo_id)
            ->activos()
            ->with('alumno')
            ->orderBy('usuarios.nombre')
            ->orderBy('grupo_alumnos.id')
            ->get();

        // * Los intentos y las calificaciones de todos se traen de una vez, y no alumno por alumno.
        $intentos = $examen->intentos()->orderBy('numero')->get()->groupBy('alumno_id');
        $calificaciones = $examen->calificaciones()->get()->keyBy('alumno_id');

        $alumnos = [];
        $puntajes = [];
        $presentaron = 0;

        foreach ($miembros as $miembro) {
            // Si no ha empezado el examen, es una lista vacía.
            $susIntentos = $intentos->get($miembro->alumno_id, []);
            $calificacion = $calificaciones->get($miembro->alumno_id);
            $estado = 'sin_presentar';
            $yaEnvio = false;

            // * Van del primero al último: al terminar queda el estado del último intento.
            foreach ($susIntentos as $intento) {
                $estado = $intento->estado->value;

                if ($intento->estado !== EstadoIntento::EnCurso) {
                    $yaEnvio = true;
                }
            }

            // * Primero se cuenta y después se filtra: el resumen es de todo el grupo.
            if ($yaEnvio) {
                $presentaron++;
            }

            if ($calificacion !== null) {
                $puntajes[] = (float) $calificacion->puntaje;
            }

            if ($request->filled('estado') && $request->estado !== $estado) {
                continue;
            }

            if ($request->filled('buscar') && ! $this->coincide($miembro, $request->buscar)) {
                continue;
            }

            $fila = [
                /** @var int */
                'alumno_id' => $miembro->alumno_id,
                'numero_cuenta' => $miembro->alumno->numero_cuenta,
                'nombre' => $miembro->alumno->nombre,
                /** @var 'sin_presentar'|'en_curso'|'enviado'|'calificado' */
                'estado' => $estado,
                'intentos_usados' => count($susIntentos),
                /** @var CalificacionResource|null */
                'calificacion' => null,
            ];

            // Puede tenerla sin haber presentado, si se la puso el docente.
            if ($calificacion !== null) {
                $fila['calificacion'] = new CalificacionResource($calificacion);
            }

            $alumnos[] = $fila;
        }

        $promedio = null;
        $masAlta = null;
        $masBaja = null;

        // Sin calificaciones no hay nada que promediar.
        if (count($puntajes) > 0) {
            $promedio = round(array_sum($puntajes) / count($puntajes), 2);
            $masAlta = max($puntajes);
            $masBaja = min($puntajes);
        }

        return response()->json([
            'data' => [
                'examen_id' => $examen->id,
                'titulo' => $examen->titulo,
                'puntaje_maximo' => $examen->puntaje_maximo,
                'intentos_maximos' => $examen->intentos_maximos,
                'resumen' => [
                    'total_alumnos' => $miembros->count(),
                    'presentaron' => $presentaron,
                    'faltan' => $miembros->count() - $presentaron,
                    /** @var float|null */
                    'promedio' => $promedio,
                    /** @var float|null */
                    'mas_alta' => $masAlta,
                    /** @var float|null */
                    'mas_baja' => $masBaja,
                ],
                'alumnos' => $alumnos,
            ],
        ]);
    }

    /**
     * Dice si el texto está en el nombre o en el número de cuenta, sin
     * importar mayúsculas.
     */
    private function coincide(GrupoAlumno $miembro, string $texto): bool
    {
        if (mb_stripos($miembro->alumno->nombre, $texto) !== false) {
            return true;
        }

        return mb_stripos($miembro->alumno->numero_cuenta, $texto) !== false;
    }
}

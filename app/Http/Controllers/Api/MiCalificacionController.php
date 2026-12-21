<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoCalificacion;
use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Services\CalculadoraCalificaciones;
use App\Services\MiCalificacionCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

#[Group('Evaluación', weight: 8)]
class MiCalificacionController extends Controller
{
    /**
     * Ver mis calificaciones de un curso
     *
     * Para el alumno: devuelve su calificación del curso, su calificación en
     * cada rubro y la lista de actividades con su puntaje, los comentarios del
     * docente y la fecha de publicación. Solo trae las calificaciones de quien
     * hace la petición.
     *
     * Las calificaciones van de 0 a 10, cortadas a dos decimales sin redondear.
     * Mientras falten rubros por evaluar, `tipo` es `parcial` y se calcula solo
     * con los rubros que ya tienen calificaciones; cuando todos tienen, es
     * `final`. Una `calificacion` en `null` significa sin calificaciones aún.
     *
     * Si la calificación de una actividad no se ha publicado, `calificada` es
     * false y no entra al cálculo.
     */
    public function show(Request $request, Curso $curso): JsonResponse
    {
        Gate::authorize('verMiCalificacion', $curso);

        $alumnoId = $request->user()->id;

        // * Se guarda en Redis; MiCalificacionCache la borra cuando algo cambia.
        $datos = Cache::remember(MiCalificacionCache::clave($curso->id, $alumnoId), now()->addHour(), function () use ($curso, $alumnoId) {
            return $this->calcular($curso, $alumnoId);
        });

        return response()->json([
            'data' => $datos,
        ]);
    }

    /**
     * Arma las calificaciones de un alumno en el curso.
     *
     * ! Solo lleva textos, números y listas: es lo que se puede guardar en la caché.
     */
    private function calcular(Curso $curso, int $alumnoId): array
    {
        // ! Solo su propia calificación y solo si está publicada: un borrador nunca se deja ver.
        $actividades = $curso->actividades()
            ->where('estado', EstadoActividad::Publicada)
            ->with(['calificaciones' => function ($calificaciones) use ($alumnoId) {
                $calificaciones->where('alumno_id', $alumnoId)
                    ->where('estado', EstadoCalificacion::Publicada);
            }])
            ->orderBy('fecha_limite')
            ->orderBy('id')
            ->get();

        $listaActividades = [];
        // Suma de puntos de cada rubro, buscable por el id del rubro.
        $obtenidos = [];
        $maximos = [];

        foreach ($actividades as $actividad) {
            $datos = [
                'id' => $actividad->id,
                'rubro_id' => $actividad->rubro_id,
                // tarea o examen.
                'tipo' => $actividad->tipo->value,
                'titulo' => $actividad->titulo,
                'puntaje_maximo' => $actividad->puntaje_maximo,
                'calificada' => false,
                'puntaje' => null,
                'comentarios' => null,
                'publicada_en' => null,
            ];

            $calificacion = $actividad->calificaciones->first();

            if ($calificacion !== null) {
                $datos['calificada'] = true;
                $datos['puntaje'] = $calificacion->puntaje;
                $datos['comentarios'] = $calificacion->comentarios;
                $datos['publicada_en'] = $calificacion->publicada_en->toJSON();

                $rubroId = $actividad->rubro_id;

                if (! isset($maximos[$rubroId])) {
                    $obtenidos[$rubroId] = 0;
                    $maximos[$rubroId] = 0;
                }

                $obtenidos[$rubroId] = $obtenidos[$rubroId] + (float) $calificacion->puntaje;
                $maximos[$rubroId] = $maximos[$rubroId] + (float) $actividad->puntaje_maximo;
            }

            $listaActividades[] = $datos;
        }

        $rubros = $curso->rubros()->orderBy('id')->get();
        $listaRubros = [];
        $paraCalcular = [];

        foreach ($rubros as $rubro) {
            $calificacionRubro = null;

            if (isset($maximos[$rubro->id])) {
                $calificacionRubro = CalculadoraCalificaciones::rubro($obtenidos[$rubro->id], $maximos[$rubro->id]);
            }

            // * El curso se calcula con todos los decimales; al alumno se le muestran dos.
            $paraCalcular[] = [
                'porcentaje' => $rubro->porcentaje,
                'calificacion' => $calificacionRubro,
            ];

            $listaRubros[] = [
                'id' => $rubro->id,
                'nombre' => $rubro->nombre,
                'porcentaje' => $rubro->porcentaje,
                'calificacion' => CalculadoraCalificaciones::truncar($calificacionRubro),
            ];
        }

        $tipo = 'parcial';

        if (CalculadoraCalificaciones::esFinal($paraCalcular)) {
            $tipo = 'final';
        }

        return [
            'curso_id' => $curso->id,
            'calificacion' => CalculadoraCalificaciones::truncar(CalculadoraCalificaciones::curso($paraCalcular)),
            'tipo' => $tipo,
            'rubros' => $listaRubros,
            'actividades' => $listaActividades,
        ];
    }
}

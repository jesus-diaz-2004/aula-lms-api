<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoIntento;
use App\Http\Controllers\Controller;
use App\Http\Resources\IntentoExamenResource;
use App\Models\Actividad;
use App\Models\IntentoExamen;
use App\Models\RespuestaExamen;
use App\Services\RelojIntento;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
     */
    public function iniciar(Request $request, Actividad $examen): JsonResponse
    {
        // TODO: HU-39 T7 revisar que sea alumno activo del grupo, la ventana, los intentos disponibles y un solo intento en curso.

        // * A un alumno, un examen en borrador se le contesta igual que si no existiera.
        if ($examen->estado !== EstadoActividad::Publicada) {
            abort(404);
        }

        $alumno = $request->user();

        $ultimoNumero = IntentoExamen::where('actividad_id', $examen->id)
            ->where('alumno_id', $alumno->id)
            ->max('numero');

        // El intento y su documento de respuestas se crean juntos: si MongoDB
        // falla, el intento tampoco se guarda.
        $intento = DB::transaction(function () use ($examen, $alumno, $ultimoNumero) {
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
            'segundos_restantes' => $segundosRestantes,
        ], 201);
    }
}

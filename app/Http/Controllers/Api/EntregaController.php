<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoEntrega;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entregas\RegistrarEntregaRequest;
use App\Http\Resources\EntregaResource;
use App\Models\Actividad;
use App\Models\Entrega;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Group('Evaluación', weight: 8)]
class EntregaController extends Controller
{
    /**
     * Entregar una tarea
     *
     * El alumno entrega la tarea con texto, archivos (hasta 5) o ambos. Se
     * envía como `multipart/form-data`. La fecha y hora se toman del reloj
     * del servidor. Si ya la entregó, responde 409: debe modificar su entrega.
     */
    public function store(RegistrarEntregaRequest $request, Actividad $tarea): JsonResponse
    {
        $alumno = $request->user();

        $yaEntrego = Entrega::where('actividad_id', $tarea->id)
            ->where('alumno_id', $alumno->id)
            ->exists();

        if ($yaEntrego) {
            return response()->json([
                'message' => 'Ya entregaste esta tarea. Puedes modificar tu entrega.',
            ], 409);
        }

        // Primero se guardan los archivos en el disco para tener sus rutas.
        $archivosGuardados = [];

        foreach ($request->file('archivos', []) as $archivo) {
            $archivosGuardados[] = [
                // * store() le pone un nombre aleatorio: así no se pisan dos archivos con el mismo nombre.
                'ruta' => $archivo->store('entregas/tarea_'.$tarea->id, Entrega::DISCO),
                'nombre_original' => $archivo->getClientOriginalName(),
                // Se toma del contenido real, no de lo que dice el navegador.
                'mime' => $archivo->getMimeType(),
                'tamano' => $archivo->getSize(),
            ];
        }

        try {
            // La entrega y sus archivos se guardan juntos: o todo o nada.
            $entrega = DB::transaction(function () use ($request, $tarea, $alumno, $archivosGuardados) {
                $entrega = Entrega::create([
                    'actividad_id' => $tarea->id,
                    'alumno_id' => $alumno->id,
                    'texto' => $request->texto,
                    // TODO: HU-29 T4 marcarla como tardía si ya pasó la fecha límite.
                    'estado' => EstadoEntrega::Entregada,
                    // * Reloj del servidor: el alumno no puede mandar la fecha.
                    'entregada_en' => now(),
                ]);

                foreach ($archivosGuardados as $datosArchivo) {
                    $entrega->archivos()->create($datosArchivo);
                }

                return $entrega;
            });
        } catch (Throwable $error) {
            // Si no se pudo registrar, se borran los archivos para que no queden sueltos en el disco.
            foreach ($archivosGuardados as $datosArchivo) {
                Storage::disk(Entrega::DISCO)->delete($datosArchivo['ruta']);
            }

            throw $error;
        }

        $entrega->load('archivos');

        return response()->json([
            'message' => 'Tarea entregada.',
            'entrega' => new EntregaResource($entrega),
        ], 201);
    }
}

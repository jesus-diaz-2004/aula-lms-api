<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoActividad;
use App\Enums\EstadoEntrega;
use App\Enums\TipoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entregas\ModificarEntregaRequest;
use App\Http\Requests\Entregas\RegistrarEntregaRequest;
use App\Http\Requests\Entregas\RetirarEntregaRequest;
use App\Http\Resources\EntregaResource;
use App\Models\Actividad;
use App\Models\Entrega;
use App\Models\Usuario;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

#[Group('Evaluación', weight: 8)]
class EntregaController extends Controller
{
    /**
     * Ver mi entrega
     *
     * Devuelve la entrega del alumno que hace la petición, con su texto y los
     * datos de sus archivos. Si todavía no ha entregado, responde 404.
     */
    public function show(Request $request, Actividad $tarea): JsonResponse
    {
        Gate::authorize('entregarTareas', $tarea->curso);
        $this->revisarQueEstePublicada($tarea);

        $entrega = $this->entregaDelAlumno($tarea, $request->user());
        $entrega->load('archivos');

        return response()->json([
            'data' => new EntregaResource($entrega),
        ]);
    }

    /**
     * Entregar una tarea
     *
     * El alumno entrega la tarea con texto, archivos (hasta 5) o ambos. Se
     * envía como `multipart/form-data`. La fecha y hora se toman del reloj
     * del servidor. Si ya la entregó, responde 409: debe modificar su entrega.
     *
     * Después de la fecha límite, la entrega queda como tardía si la tarea
     * acepta entregas tardías; si no las acepta, responde 422.
     */
    public function store(RegistrarEntregaRequest $request, Actividad $tarea): JsonResponse
    {
        $this->revisarQueEstePublicada($tarea);

        $alumno = $request->user();

        $yaEntrego = Entrega::where('actividad_id', $tarea->id)
            ->where('alumno_id', $alumno->id)
            ->exists();

        if ($yaEntrego) {
            return response()->json([
                'message' => 'Ya entregaste esta tarea. Puedes modificar tu entrega.',
            ], 409);
        }

        // * Se usa la misma hora para decidir si es tardía y para guardarla.
        $ahora = now();
        $estado = $this->estadoSegunLaFecha($tarea, $ahora);

        // Primero se guardan los archivos en el disco para tener sus rutas.
        $archivosGuardados = $this->guardarArchivos($request->file('archivos', []), $tarea);

        try {
            // La entrega y sus archivos se guardan juntos: o todo o nada.
            $entrega = DB::transaction(function () use ($request, $tarea, $alumno, $estado, $ahora, $archivosGuardados) {
                $entrega = Entrega::create([
                    'actividad_id' => $tarea->id,
                    'alumno_id' => $alumno->id,
                    'texto' => $request->texto,
                    'estado' => $estado,
                    // * Reloj del servidor: el alumno no puede mandar la fecha.
                    'entregada_en' => $ahora,
                ]);

                foreach ($archivosGuardados as $datosArchivo) {
                    $entrega->archivos()->create($datosArchivo);
                }

                return $entrega;
            });
        } catch (Throwable $error) {
            // Si no se pudo registrar, se borran los archivos para que no queden sueltos en el disco.
            Entrega::borrarDelDisco($this->rutasDe($archivosGuardados));

            throw $error;
        }

        $entrega->load('archivos');

        return response()->json([
            'message' => 'Tarea entregada.',
            'entrega' => new EntregaResource($entrega),
        ], 201);
    }

    /**
     * Modificar mi entrega
     *
     * El alumno cambia el texto, agrega archivos nuevos (`archivos[]`) y quita
     * archivos que ya tenía (`eliminar_archivos[]`, con sus ids). Para
     * reemplazar un archivo se quita el viejo y se agrega el nuevo en la misma
     * petición. Si no se manda `texto`, se queda igual; si se manda vacío, se
     * borra. Al final debe quedar texto o al menos un archivo, y no más de 5
     * archivos. La fecha de entrega se actualiza con el reloj del servidor.
     *
     * Después de la fecha límite solo se puede si la tarea acepta entregas
     * tardías, y la entrega pasa a ser tardía; si no las acepta, responde 422.
     * Si la entrega ya está calificada, responde 409.
     *
     * Se envía como `multipart/form-data` con **POST** y el campo
     * `_method=PUT`, porque PHP solo lee archivos enviados por POST.
     */
    #[Response(409, 'La entrega ya está calificada.', type: 'array{message: string}')]
    public function update(ModificarEntregaRequest $request, Actividad $tarea): JsonResponse
    {
        $this->revisarQueEstePublicada($tarea);

        $entrega = $this->entregaDelAlumno($tarea, $request->user());
        $this->revisarQueNoEsteCalificada($entrega);

        // * Cuenta la hora del último cambio: si cambia su entrega tarde, pasa a ser tardía.
        $ahora = now();
        $estado = $this->estadoSegunLaFecha($tarea, $ahora);

        $entrega->load('archivos');

        // Los archivos a quitar deben ser de esta entrega.
        $idsAEliminar = $request->input('eliminar_archivos', []);
        $archivosAEliminar = [];

        foreach ($idsAEliminar as $id) {
            $archivo = $entrega->archivos->firstWhere('id', (int) $id);

            if ($archivo === null) {
                throw ValidationException::withMessages([
                    'eliminar_archivos' => 'Uno de los archivos a eliminar no pertenece a tu entrega.',
                ]);
            }

            $archivosAEliminar[] = $archivo;
        }

        $archivosNuevos = $request->file('archivos', []);

        // * Se cuentan los que se quedan más los nuevos: el máximo es por entrega.
        $totalArchivos = $entrega->archivos->count() - count($archivosAEliminar) + count($archivosNuevos);

        if ($totalArchivos > Entrega::MAX_ARCHIVOS) {
            throw ValidationException::withMessages([
                'archivos' => 'Tu entrega puede tener como máximo '.Entrega::MAX_ARCHIVOS.' archivos.',
            ]);
        }

        // Si no mandó el texto, se conserva el que ya tenía.
        $texto = $entrega->texto;

        if ($request->has('texto')) {
            $texto = $request->texto;
        }

        // * Igual que al entregar: debe quedar texto, al menos un archivo, o ambos.
        if (blank($texto) && $totalArchivos === 0) {
            throw ValidationException::withMessages([
                'texto' => 'La entrega debe incluir texto, al menos un archivo, o ambos.',
            ]);
        }

        $archivosGuardados = $this->guardarArchivos($archivosNuevos, $tarea);

        try {
            DB::transaction(function () use ($entrega, $texto, $estado, $ahora, $archivosAEliminar, $archivosGuardados) {
                $entrega->update([
                    'texto' => $texto,
                    'estado' => $estado,
                    'entregada_en' => $ahora,
                ]);

                foreach ($archivosAEliminar as $archivo) {
                    $archivo->delete();
                }

                foreach ($archivosGuardados as $datosArchivo) {
                    $entrega->archivos()->create($datosArchivo);
                }
            });
        } catch (Throwable $error) {
            // Si no se pudo guardar, se borran los archivos nuevos y la entrega queda como estaba.
            Entrega::borrarDelDisco($this->rutasDe($archivosGuardados));

            throw $error;
        }

        // * Ya guardado el cambio, se borran del disco los archivos que quitó.
        $rutasAEliminar = [];

        foreach ($archivosAEliminar as $archivo) {
            $rutasAEliminar[] = $archivo->ruta;
        }

        Entrega::borrarDelDisco($rutasAEliminar);

        $entrega->load('archivos');

        return response()->json([
            'message' => 'Entrega modificada.',
            'entrega' => new EntregaResource($entrega),
        ]);
    }

    /**
     * Retirar mi entrega
     *
     * Borra la entrega del alumno y sus archivos. La tarea vuelve a quedar
     * pendiente y la puede entregar de nuevo.
     *
     * Después de la fecha límite solo se puede si la tarea acepta entregas
     * tardías; si no, responde 422. Si ya está calificada, responde 409.
     */
    #[Response(409, 'La entrega ya está calificada.', type: 'array{message: string}')]
    public function destroy(RetirarEntregaRequest $request, Actividad $tarea): JsonResponse
    {
        $this->revisarQueEstePublicada($tarea);

        $entrega = $this->entregaDelAlumno($tarea, $request->user());
        $this->revisarQueNoEsteCalificada($entrega);
        // Aquí solo importa que la tarea siga abierta; el estado no se usa.
        $this->estadoSegunLaFecha($tarea, now());

        $rutas = [];

        foreach ($entrega->archivos as $archivo) {
            $rutas[] = $archivo->ruta;
        }

        // * Primero el registro: si borrar un archivo falla, solo queda un archivo suelto que nadie ve.
        // Las filas de sus archivos se borran solas con la entrega.
        $entrega->delete();
        Entrega::borrarDelDisco($rutas);

        return response()->json([
            'message' => 'Entrega retirada. La tarea vuelve a estar pendiente.',
        ]);
    }

    /**
     * Si la tarea no está publicada, responde 404: al alumno se le contesta
     * igual que si no existiera.
     */
    private function revisarQueEstePublicada(Actividad $tarea): void
    {
        // Los exámenes están en la misma tabla, pero no se entregan por aquí.
        if ($tarea->tipo !== TipoActividad::Tarea) {
            abort(404);
        }

        if ($tarea->estado !== EstadoActividad::Publicada) {
            abort(404);
        }
    }

    /**
     * Dice si lo que se entrega a esa hora es a tiempo o tardío. Si la tarea ya
     * cerró, responde 422.
     */
    private function estadoSegunLaFecha(Actividad $tarea, Carbon $ahora): EstadoEntrega
    {
        if ($ahora->lessThanOrEqualTo($tarea->fecha_limite)) {
            return EstadoEntrega::Entregada;
        }

        if (! $tarea->acepta_tardias) {
            abort(422, 'La fecha límite ya pasó y esta tarea no acepta entregas tardías.');
        }

        return EstadoEntrega::Tardia;
    }

    /**
     * Si el docente ya calificó la entrega, responde 409.
     */
    private function revisarQueNoEsteCalificada(Entrega $entrega): void
    {
        if ($entrega->estaCalificada()) {
            abort(409, 'Tu entrega ya está calificada: no la puedes modificar ni retirar.');
        }
    }

    /**
     * Busca la entrega del alumno en la tarea; si no ha entregado, responde 404.
     */
    private function entregaDelAlumno(Actividad $tarea, Usuario $alumno): Entrega
    {
        $entrega = Entrega::where('actividad_id', $tarea->id)
            ->where('alumno_id', $alumno->id)
            ->first();

        if ($entrega === null) {
            // * Se manda la respuesta completa: con abort(404, texto) saldría el mensaje general de la API.
            abort(response()->json([
                'message' => 'Todavía no has entregado esta tarea.',
            ], 404));
        }

        return $entrega;
    }

    /**
     * Guarda los archivos en el disco y devuelve sus datos para crear las filas.
     *
     * @param  array<int, UploadedFile>  $archivos
     * @return array<int, array<string, mixed>>
     */
    private function guardarArchivos(array $archivos, Actividad $tarea): array
    {
        $archivosGuardados = [];

        foreach ($archivos as $archivo) {
            $archivosGuardados[] = [
                // * store() le pone un nombre aleatorio: así no se pisan dos archivos con el mismo nombre.
                'ruta' => $archivo->store('entregas/tarea_'.$tarea->id, Entrega::DISCO),
                'nombre_original' => $archivo->getClientOriginalName(),
                // Se toma del contenido real, no de lo que dice el navegador.
                'mime' => $archivo->getMimeType(),
                'tamano' => $archivo->getSize(),
            ];
        }

        return $archivosGuardados;
    }

    /**
     * @param  array<int, array<string, mixed>>  $archivosGuardados
     * @return array<int, string>
     */
    private function rutasDe(array $archivosGuardados): array
    {
        $rutas = [];

        foreach ($archivosGuardados as $datosArchivo) {
            $rutas[] = $datosArchivo['ruta'];
        }

        return $rutas;
    }
}

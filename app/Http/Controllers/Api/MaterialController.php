<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoMaterial;
use App\Enums\TipoMaterial;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materiales\ActualizarMaterialRequest;
use App\Http\Requests\Materiales\CambiarEstadoMaterialRequest;
use App\Http\Requests\Materiales\EliminarMaterialRequest;
use App\Http\Requests\Materiales\MoverMaterialRequest;
use App\Http\Requests\Materiales\ReemplazarArchivoRequest;
use App\Http\Requests\Materiales\RegistrarArchivoRequest;
use App\Http\Requests\Materiales\RegistrarMaterialRequest;
use App\Enums\Rol;
use App\Http\Resources\MaterialResource;
use App\Models\Curso;
use App\Models\Material;
use App\Models\Seccion;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;
use Throwable;

#[Group('Contenido', weight: 6)]
class MaterialController extends Controller
{
    /**
     * Registrar un material
     *
     * Agrega un texto o un enlace a la sección. Se crea como borrador, así que
     * los alumnos no lo ven hasta que se publique. Queda al final de los
     * materiales de la sección. Un texto pide `contenido` y su HTML se limpia
     * antes de guardarlo; un enlace pide una `url` http o https.
     */
    public function store(RegistrarMaterialRequest $request, Seccion $seccion): JsonResponse
    {
        // * Un texto guarda solo su HTML (ya limpio) y un enlace solo su URL.
        $contenido = null;
        $url = null;

        if ($request->tipo === TipoMaterial::Texto->value) {
            $contenido = $request->contenido;
        } else {
            $url = $request->url;
        }

        $material = Material::create([
            // El curso se copia de la sección para no tener que buscarla cada vez.
            'curso_id' => $seccion->curso_id,
            'seccion_id' => (string) $seccion->id,
            'tipo' => $request->tipo,
            'titulo' => $request->titulo,
            'contenido' => $contenido,
            'url' => $url,
            'estado' => EstadoMaterial::Borrador,
            'orden' => $this->siguienteOrden($seccion),
        ]);

        return response()->json([
            'message' => 'Material registrado.',
            'material' => new MaterialResource($material),
        ], 201);
    }

    /**
     * Subir un archivo
     *
     * Agrega un archivo a la sección (presentación, documento, etc.). Se crea
     * como borrador y queda al final de los materiales de la sección. Se
     * envía como `multipart/form-data`.
     */
    public function storeArchivo(RegistrarArchivoRequest $request, Seccion $seccion): JsonResponse
    {
        $archivo = $request->file('archivo');

        // * store() le pone un nombre aleatorio: así no se pisan dos archivos con el mismo nombre.
        $ruta = $archivo->store('materiales/curso_'.$seccion->curso_id, Material::DISCO);

        try {
            $material = Material::create([
                'curso_id' => $seccion->curso_id,
                'seccion_id' => (string) $seccion->id,
                'tipo' => TipoMaterial::Archivo,
                'titulo' => $request->titulo,
                'estado' => EstadoMaterial::Borrador,
                'orden' => $this->siguienteOrden($seccion),
                // El nombre original se guarda para mostrarlo y para la descarga.
                'nombre_original' => $archivo->getClientOriginalName(),
                'tamano' => $archivo->getSize(),
                // Se toma del contenido real, no de lo que dice el navegador.
                'mime' => $archivo->getMimeType(),
                'ruta' => $ruta,
            ]);
        } catch (Throwable $error) {
            // Si no se pudo registrar, se borra el archivo para que no quede suelto en el disco.
            Material::borrarDelDisco($ruta);

            throw $error;
        }

        return response()->json([
            'message' => 'Archivo registrado.',
            'material' => new MaterialResource($material),
        ], 201);
    }

    /**
     * Reemplazar un archivo
     *
     * Cambia el archivo de un material de tipo archivo por uno nuevo. El
     * anterior se borra del almacenamiento. El título, el estado y el lugar
     * en la sección no cambian. Se envía como `multipart/form-data`.
     */
    public function reemplazarArchivo(ReemplazarArchivoRequest $request, Material $material): JsonResponse
    {
        $archivo = $request->file('archivo');
        $rutaAnterior = $material->ruta;

        // * Primero se guarda el nuevo: si algo falla, el material sigue con su archivo de antes.
        $ruta = $archivo->store('materiales/curso_'.$material->curso_id, Material::DISCO);

        try {
            $material->nombre_original = $archivo->getClientOriginalName();
            $material->tamano = $archivo->getSize();
            $material->mime = $archivo->getMimeType();
            $material->ruta = $ruta;
            $material->save();
        } catch (Throwable $error) {
            Material::borrarDelDisco($ruta);

            throw $error;
        }

        // Ya nadie usa el archivo anterior.
        Material::borrarDelDisco($rutaAnterior);

        return response()->json([
            'message' => 'Archivo reemplazado.',
            'material' => new MaterialResource($material),
        ]);
    }

    /**
     * Editar un material
     *
     * Cambia el título y, según el tipo, el texto o la URL. El tipo no se
     * puede cambiar. El HTML del texto se limpia antes de guardarlo.
     */
    public function update(ActualizarMaterialRequest $request, Material $material): JsonResponse
    {
        $material->titulo = $request->titulo;

        // * Un archivo solo cambia su título aquí; su contenido se reemplaza en otro endpoint.
        if ($material->tipo === TipoMaterial::Texto) {
            $material->contenido = $request->contenido;
        } elseif ($material->tipo === TipoMaterial::Enlace) {
            $material->url = $request->url;
        }

        $material->save();

        return response()->json([
            'message' => 'Material actualizado.',
            'material' => new MaterialResource($material),
        ]);
    }

    /**
     * Mover un material
     *
     * Lo pasa a otra sección del mismo curso, o lo cambia de lugar dentro de
     * la suya, en la posición de `orden` (1 es el primero). Si no se manda
     * `orden`, o es mayor que la cantidad de materiales, queda al final.
     * Devuelve los materiales de la sección de destino ya ordenados.
     */
    public function mover(MoverMaterialRequest $request, Material $material): JsonResponse
    {
        $seccionDestino = (string) $request->seccion_id;

        // Los materiales del destino, sin el que se mueve (puede estar ahí si se reordena).
        $otros = [];

        foreach (Material::where('seccion_id', $seccionDestino)->orderBy('orden')->get() as $otro) {
            if ((string) $otro->id !== (string) $material->id) {
                $otros[] = $otro;
            }
        }

        $posicion = count($otros) + 1;

        if ($request->has('orden') && $request->orden < $posicion) {
            $posicion = (int) $request->orden;
        }

        // Se arma la lista nueva metiendo el material en su lugar.
        $lista = [];
        $lugar = 1;

        foreach ($otros as $otro) {
            if ($lugar === $posicion) {
                $lista[] = $material;
            }

            $lista[] = $otro;
            $lugar++;
        }

        if ($posicion === count($otros) + 1) {
            $lista[] = $material;
        }

        // * Se numera de nuevo toda la sección para que el orden quede 1, 2, 3... sin repetidos.
        $orden = 1;

        foreach ($lista as $item) {
            $item->seccion_id = $seccionDestino;
            $item->orden = $orden;
            // save() solo escribe si algo cambió.
            $item->save();
            $orden++;
        }

        return response()->json([
            'message' => 'Material movido.',
            'materiales' => MaterialResource::collection($lista),
        ]);
    }

    /**
     * Publicar u ocultar un material
     *
     * Con `publicado` los alumnos del grupo lo ven de inmediato; con
     * `borrador` vuelve a quedar oculto y solo lo ve el docente. Mandar el
     * estado que ya tiene no cambia nada.
     */
    public function cambiarEstado(CambiarEstadoMaterialRequest $request, Material $material): JsonResponse
    {
        // * Se manda el estado final (no "cambiar"): así un doble clic no lo vuelve a ocultar.
        $material->estado = EstadoMaterial::from($request->estado);
        $material->save();

        $mensaje = 'Material ocultado.';

        if ($material->estado === EstadoMaterial::Publicado) {
            $mensaje = 'Material publicado.';
        }

        return response()->json([
            'message' => $mensaje,
            'material' => new MaterialResource($material),
        ]);
    }

    /**
     * Descargar un archivo
     *
     * Entrega el archivo de un material con su nombre original. Lo pueden
     * descargar el administrador, el docente asignado y los alumnos activos
     * del grupo del curso. El alumno solo descarga materiales publicados: un
     * borrador le responde 404, como si no existiera.
     */
    public function descargar(Request $request, Material $material): StreamedResponse
    {
        $curso = Curso::findOrFail($material->curso_id);

        // ! Los archivos no tienen URL pública: este permiso es lo único que los protege.
        Gate::authorize('view', $curso);

        // Los 404 de la API salen con el mensaje general de bootstrap/app.php.
        if ($material->tipo !== TipoMaterial::Archivo) {
            abort(404);
        }

        // * Al alumno se le contesta igual que si no existiera, como en el listado del contenido.
        $esAlumno = $request->user()->rol === Rol::Alumno;

        if ($esAlumno && $material->estado !== EstadoMaterial::Publicado) {
            abort(404);
        }

        $disco = Storage::disk(Material::DISCO);

        if (! $disco->exists($material->ruta)) {
            abort(404);
        }

        return $disco->download($material->ruta, $material->nombre_original, [
            'Content-Type' => $this->tipoPorNombre($material->nombre_original),
        ]);
    }

    /**
     * Eliminar un material
     *
     * Lo borra de su sección. Los demás materiales conservan su orden. Si es
     * un archivo, también se borra del almacenamiento.
     */
    public function destroy(EliminarMaterialRequest $request, Material $material): JsonResponse
    {
        // * Primero el registro: si borrar el archivo falla, solo queda un archivo suelto que nadie ve.
        $material->delete();
        Material::borrarDelDisco($material->ruta);

        return response()->json([
            'message' => 'Material eliminado.',
        ]);
    }

    /**
     * Tipo del archivo según la extensión de su nombre original.
     *
     * No se usa el mime guardado: un .docx por dentro es un .zip y se
     * descargaría como zip.
     */
    private function tipoPorNombre(string $nombre): string
    {
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $tipos = MimeTypes::getDefault()->getMimeTypes($extension);

        // Si la extensión no se conoce, se manda como archivo genérico.
        if (count($tipos) === 0) {
            return 'application/octet-stream';
        }

        return $tipos[0];
    }

    /**
     * Lugar que le toca a un material nuevo: al final de su sección.
     */
    private function siguienteOrden(Seccion $seccion): int
    {
        // * Se toma el orden más alto y no el total, porque al borrar o mover quedan huecos.
        $ordenMayor = Material::where('seccion_id', (string) $seccion->id)->max('orden');

        if ($ordenMayor === null) {
            return 1;
        }

        return $ordenMayor + 1;
    }
}

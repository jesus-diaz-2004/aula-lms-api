<?php

namespace App\Http\Requests\Materiales;

use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegistrarArchivoRequest extends FormRequest
{
    // * Lista del punto 7 de los acuerdos de trabajo (jpeg es lo mismo que jpg).
    public const EXTENSIONES_PERMITIDAS = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt',
        'xls', 'xlsx', 'ods', 'csv',
        'ppt', 'pptx', 'odp',
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp3', 'mp4',
        'zip', '7z',
    ];

    // 20 MB en kilobytes, que es como lo mide la regla max de Laravel.
    public const TAMANO_MAXIMO_KB = 20480;

    public function authorize(): bool
    {
        // La sección está en MongoDB y el curso en PostgreSQL: se busca su curso a mano.
        $curso = Curso::find($this->route('seccion')->curso_id);

        if ($curso === null) {
            return false;
        }

        return $this->user()->can('gestionarContenido', $curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nombre del material, por ejemplo "Presentación del tema 1".
            'titulo' => ['required', 'string', 'max:150'],
            // Hasta 20 MB. Se aceptan documentos, hojas de cálculo, presentaciones, imágenes, mp3, mp4, zip y 7z.
            'archivo' => self::reglasArchivo(),
        ];
    }

    /**
     * Reglas del archivo. Las reutiliza el reemplazo de archivos.
     *
     * @return array<int, string>
     */
    public static function reglasArchivo(): array
    {
        $lista = implode(',', self::EXTENSIONES_PERMITIDAS);

        return [
            'required',
            'file',
            'max:'.self::TAMANO_MAXIMO_KB,
            // El nombre debe terminar en una extensión permitida.
            'extensions:'.$lista,
            // ! Revisa el contenido real: un programa renombrado a .pdf no pasa.
            'mimes:'.$lista,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede tener más de 150 caracteres.',
        ] + self::mensajesArchivo();
    }

    /**
     * Mensajes del archivo. Los reutiliza el reemplazo de archivos.
     *
     * @return array<string, string>
     */
    public static function mensajesArchivo(): array
    {
        return [
            'archivo.required' => 'El archivo es obligatorio.',
            'archivo.file' => 'No se recibió un archivo válido.',
            // Sale cuando el archivo ni siquiera llegó completo, casi siempre por pesar demasiado.
            'archivo.uploaded' => 'No se pudo subir el archivo. Revisa que no pese más de 20 MB.',
            'archivo.max' => 'El archivo no puede pesar más de 20 MB.',
            'archivo.extensions' => 'Tipo de archivo no permitido. Se aceptan: '.implode(', ', self::EXTENSIONES_PERMITIDAS).'.',
            'archivo.mimes' => 'El contenido del archivo no corresponde a un tipo permitido.',
        ];
    }
}

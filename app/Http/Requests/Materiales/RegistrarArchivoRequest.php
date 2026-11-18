<?php

namespace App\Http\Requests\Materiales;

use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegistrarArchivoRequest extends FormRequest
{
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
            // TODO: HU-19 tarea 3: validar el tipo real y el tamaño máximo (20 MB).
            'archivo' => ['required', 'file'],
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
            'archivo.required' => 'El archivo es obligatorio.',
            'archivo.file' => 'No se recibió un archivo válido.',
        ];
    }
}

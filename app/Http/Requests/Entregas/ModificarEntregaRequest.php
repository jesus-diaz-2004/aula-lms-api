<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\Materiales\RegistrarArchivoRequest;
use App\Models\Entrega;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ModificarEntregaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo los alumnos activos del grupo del curso.
        return $this->user()->can('entregarTareas', $this->route('tarea')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // * Si no se manda, el texto se queda igual; si se manda vacío, se borra.
            'texto' => ['nullable', 'string', 'max:'.Entrega::MAX_CARACTERES_TEXTO],
            // Archivos nuevos que se agregan a la entrega.
            'archivos' => ['nullable', 'array', 'max:'.Entrega::MAX_ARCHIVOS],
            // * Las mismas reglas de tipo y tamaño (20 MB) que los materiales del curso.
            'archivos.*' => RegistrarArchivoRequest::reglasArchivo(),
            // Ids de los archivos de la entrega que se quitan.
            'eliminar_archivos' => ['nullable', 'array'],
            'eliminar_archivos.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'texto.string' => 'El texto de la entrega debe ser texto.',
            'texto.max' => 'El texto de la entrega es demasiado largo.',
            'archivos.array' => 'Los archivos deben enviarse como una lista.',
            'archivos.max' => 'Puedes adjuntar como máximo '.Entrega::MAX_ARCHIVOS.' archivos.',
            'eliminar_archivos.array' => 'Los archivos a eliminar deben enviarse como una lista.',
            'eliminar_archivos.*.integer' => 'Cada archivo a eliminar debe indicarse con su id.',
            'eliminar_archivos.*.distinct' => 'Un archivo a eliminar está repetido.',
        ] + RegistrarArchivoRequest::mensajesArchivo('archivos.*');
    }
}

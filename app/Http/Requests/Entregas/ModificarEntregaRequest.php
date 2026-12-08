<?php

namespace App\Http\Requests\Entregas;

use App\Enums\Rol;
use App\Models\Entrega;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ModificarEntregaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-29 T4 revisar que el alumno sea del grupo y que la tarea esté publicada.
        return $this->user()->rol === Rol::Alumno;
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
            // TODO: HU-29 T5 usar las reglas de tipo y tamaño de los materiales.
            'archivos.*' => ['file'],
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
            'archivos.*.file' => 'No se recibió un archivo válido.',
            'eliminar_archivos.array' => 'Los archivos a eliminar deben enviarse como una lista.',
            'eliminar_archivos.*.integer' => 'Cada archivo a eliminar debe indicarse con su id.',
            'eliminar_archivos.*.distinct' => 'Un archivo a eliminar está repetido.',
        ];
    }
}

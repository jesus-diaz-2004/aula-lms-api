<?php

namespace App\Http\Requests\Entregas;

use App\Enums\Rol;
use App\Models\Entrega;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegistrarEntregaRequest extends FormRequest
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
            // * La entrega lleva texto, archivos o ambos.
            'texto' => ['required_without:archivos', 'nullable', 'string', 'max:'.Entrega::MAX_CARACTERES_TEXTO],
            'archivos' => ['nullable', 'array', 'max:'.Entrega::MAX_ARCHIVOS],
            // TODO: HU-29 T5 usar las reglas de tipo y tamaño de los materiales.
            'archivos.*' => ['file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'texto.required_without' => 'La entrega debe incluir texto, al menos un archivo, o ambos.',
            'texto.string' => 'El texto de la entrega debe ser texto.',
            'texto.max' => 'El texto de la entrega es demasiado largo.',
            'archivos.array' => 'Los archivos deben enviarse como una lista.',
            'archivos.max' => 'Puedes adjuntar como máximo '.Entrega::MAX_ARCHIVOS.' archivos.',
            'archivos.*.file' => 'No se recibió un archivo válido.',
        ];
    }
}

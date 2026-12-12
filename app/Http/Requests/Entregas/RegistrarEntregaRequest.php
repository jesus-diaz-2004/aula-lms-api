<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\Materiales\RegistrarArchivoRequest;
use App\Models\Entrega;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegistrarEntregaRequest extends FormRequest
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
            // * La entrega lleva texto, archivos o ambos.
            'texto' => ['required_without:archivos', 'nullable', 'string', 'max:'.Entrega::MAX_CARACTERES_TEXTO],
            'archivos' => ['nullable', 'array', 'max:'.Entrega::MAX_ARCHIVOS],
            // * Las mismas reglas de tipo y tamaño (20 MB) que los materiales del curso.
            'archivos.*' => RegistrarArchivoRequest::reglasArchivo(),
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
        ] + RegistrarArchivoRequest::mensajesArchivo('archivos.*');
    }
}

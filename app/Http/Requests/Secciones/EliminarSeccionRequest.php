<?php

namespace App\Http\Requests\Secciones;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EliminarSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-17 tarea 5: solo el docente asignado al curso puede eliminar secciones.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Va en la URL (?confirmar=1). Solo hace falta si la sección tiene materiales.
            'confirmar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmar.boolean' => 'La confirmación debe ser 1 o 0.',
        ];
    }
}

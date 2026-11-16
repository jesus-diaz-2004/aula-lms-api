<?php

namespace App\Http\Requests\Secciones;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-17 tarea 5: solo el docente asignado al curso puede editar secciones.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nombre de la unidad o tema, por ejemplo "Unidad 1".
            'titulo' => ['required', 'string', 'max:150'],
            // Mandarla en null la quita.
            'descripcion' => ['nullable', 'string'],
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
        ];
    }
}

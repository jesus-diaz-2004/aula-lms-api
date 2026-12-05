<?php

namespace App\Http\Requests\Rubros;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarRubroRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-25 tarea 6 revisar que sea el docente asignado al curso.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Por ejemplo "Tareas" o "Exámenes".
            'nombre' => [
                'required',
                'string',
                'max:100',
                // * No se repite dentro del curso; en otro curso sí puede usarse.
                Rule::unique('rubros', 'nombre')->where('curso_id', $this->route('curso')->id),
            ],
            // Entero, sin decimales.
            'porcentaje' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede tener más de 100 caracteres.',
            'nombre.unique' => 'Ya existe un rubro con ese nombre en el curso.',
            'porcentaje.required' => 'El porcentaje es obligatorio.',
            'porcentaje.integer' => 'El porcentaje debe ser un número entero.',
            'porcentaje.min' => 'El porcentaje debe ser mayor que 0.',
            'porcentaje.max' => 'El porcentaje no puede ser mayor que 100.',
        ];
    }
}

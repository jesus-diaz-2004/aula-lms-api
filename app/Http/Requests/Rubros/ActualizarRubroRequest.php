<?php

namespace App\Http\Requests\Rubros;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarRubroRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-25 tarea 6 revisar que sea el docente asignado al curso del rubro.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Es PUT: se mandan los dos campos aunque solo cambie uno.
            'nombre' => ['required', 'string', 'max:100'],
            'porcentaje' => ['required', 'integer'],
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
            'porcentaje.required' => 'El porcentaje es obligatorio.',
            'porcentaje.integer' => 'El porcentaje debe ser un número entero.',
        ];
    }
}

<?php

namespace App\Http\Requests\Examenes;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultarResultadosExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('verCalificaciones', $this->route('examen')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Solo los alumnos cuyo último intento está en este estado.
            'estado' => ['nullable', Rule::in(['sin_presentar', 'en_curso', 'enviado', 'calificado'])],
            // Parte del número de cuenta o del nombre del alumno.
            'buscar' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser sin_presentar, en_curso, enviado o calificado.',
            'buscar.string' => 'La búsqueda debe ser texto.',
            'buscar.max' => 'La búsqueda no puede tener más de 100 caracteres.',
        ];
    }
}

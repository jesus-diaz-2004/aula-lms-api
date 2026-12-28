<?php

namespace App\Http\Requests\Calificaciones;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultarCalificacionesCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('verCalificaciones', $this->route('curso'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Parte del número de cuenta o del nombre del alumno.
            'buscar' => ['nullable', 'string', 'max:100'],
            // nombre (por defecto) o calificacion, de la más baja a la más alta.
            'orden' => ['nullable', Rule::in(['nombre', 'calificacion'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buscar.string' => 'La búsqueda debe ser texto.',
            'buscar.max' => 'La búsqueda no puede tener más de 100 caracteres.',
            'orden.in' => 'El orden debe ser nombre o calificacion.',
        ];
    }
}

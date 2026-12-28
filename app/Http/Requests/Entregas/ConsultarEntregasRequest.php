<?php

namespace App\Http\Requests\Entregas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultarEntregasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('verEntregas', $this->route('tarea')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Solo los alumnos cuya entrega está en este estado.
            'estado' => ['nullable', Rule::in(['sin_entrega', 'entregada', 'tardia', 'calificada'])],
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
            'estado.in' => 'El estado debe ser sin_entrega, entregada, tardia o calificada.',
            'buscar.string' => 'La búsqueda debe ser texto.',
            'buscar.max' => 'La búsqueda no puede tener más de 100 caracteres.',
        ];
    }
}

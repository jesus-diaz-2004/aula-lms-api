<?php

namespace App\Http\Requests\Tareas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionarTareas', $this->route('curso'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'instrucciones' => ['nullable', 'string'],
            'rubro_id' => [
                'required',
                'integer',
                // * Solo un rubro de este mismo curso.
                Rule::exists('rubros', 'id')->where('curso_id', $this->route('curso')->id),
            ],
            // La columna guarda hasta 999.99 con dos decimales.
            'puntaje_maximo' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999.99'],
            'fecha_limite' => ['required', 'date'],
            'acepta_tardias' => ['sometimes', 'boolean'],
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
            'instrucciones.string' => 'Las instrucciones deben ser texto.',
            'rubro_id.required' => 'El rubro es obligatorio.',
            'rubro_id.integer' => 'El rubro no es válido.',
            'rubro_id.exists' => 'El rubro no pertenece a este curso.',
            'puntaje_maximo.required' => 'El puntaje máximo es obligatorio.',
            'puntaje_maximo.numeric' => 'El puntaje máximo debe ser un número.',
            'puntaje_maximo.decimal' => 'El puntaje máximo puede tener hasta dos decimales.',
            'puntaje_maximo.gt' => 'El puntaje máximo debe ser mayor que 0.',
            'puntaje_maximo.max' => 'El puntaje máximo no puede ser mayor que 999.99.',
            'fecha_limite.required' => 'La fecha límite es obligatoria.',
            'fecha_limite.date' => 'La fecha límite no es una fecha válida.',
            'acepta_tardias.boolean' => 'La opción de entregas tardías debe ser verdadero o falso.',
        ];
    }
}

<?php

namespace App\Http\Requests\Tareas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'titulo' => ['required', 'string'],
            'instrucciones' => ['nullable', 'string'],
            'rubro_id' => ['required', 'integer'],
            'puntaje_maximo' => ['required', 'numeric'],
            'fecha_limite' => ['required', 'date'],
            'acepta_tardias' => ['sometimes', 'boolean'],
        ];
    }
}

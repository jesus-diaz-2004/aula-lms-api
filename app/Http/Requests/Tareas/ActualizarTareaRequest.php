<?php

namespace App\Http\Requests\Tareas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso se revisa sobre el curso al que pertenece la tarea.
        return $this->user()->can('gestionarTareas', $this->route('tarea')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Es PUT: se mandan todos los campos aunque solo cambie uno.
            'titulo' => ['required', 'string'],
            'instrucciones' => ['nullable', 'string'],
            'rubro_id' => ['required', 'integer'],
            'puntaje_maximo' => ['required', 'numeric'],
            'fecha_limite' => ['required', 'date'],
            'acepta_tardias' => ['required', 'boolean'],
        ];
    }
}

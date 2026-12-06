<?php

namespace App\Http\Requests\Tareas;

use App\Enums\EstadoActividad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoTareaRequest extends FormRequest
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
            // * El docente solo publica o regresa a borrador; "programada" la pone el sistema.
            'estado' => [
                'required',
                Rule::in([
                    EstadoActividad::Borrador->value,
                    EstadoActividad::Publicada->value,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'El estado debe ser borrador o publicada.',
        ];
    }
}

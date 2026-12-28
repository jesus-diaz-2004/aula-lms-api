<?php

namespace App\Http\Requests\Materias;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CambiarEstadoMateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cambiarEstado', $this->route('materia'));
    }

    /**
     * Recibe el nuevo estado: true para activar y false para desactivar.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // bail: si una regla falla, no revisa las demás y da un solo mensaje.
        return [
            // true para activarla, false para desactivarla.
            'activa' => ['bail', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activa.required' => 'El estado es obligatorio.',
            'activa.boolean' => 'El estado debe ser true o false.',
        ];
    }
}

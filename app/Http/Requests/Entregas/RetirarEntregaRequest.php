<?php

namespace App\Http\Requests\Entregas;

use App\Enums\Rol;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RetirarEntregaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-29 T4 revisar que el alumno sea del grupo y que la tarea esté publicada.
        return $this->user()->rol === Rol::Alumno;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // No recibe datos: existe para revisar el permiso.
        return [];
    }
}

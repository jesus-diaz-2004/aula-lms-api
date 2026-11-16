<?php

namespace App\Http\Requests\Materiales;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EliminarMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-18 tarea 5: solo el docente asignado al curso puede eliminar materiales.
        return true;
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

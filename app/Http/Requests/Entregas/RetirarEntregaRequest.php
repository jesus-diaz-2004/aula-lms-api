<?php

namespace App\Http\Requests\Entregas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RetirarEntregaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo los alumnos activos del grupo del curso.
        return $this->user()->can('entregarTareas', $this->route('tarea')->curso);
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

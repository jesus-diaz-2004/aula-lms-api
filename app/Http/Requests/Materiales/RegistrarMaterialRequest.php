<?php

namespace App\Http\Requests\Materiales;

use App\Enums\TipoMaterial;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-18 tarea 5: solo el docente asignado al curso puede agregar materiales.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // texto o enlace.
            'tipo' => ['required', Rule::enum(TipoMaterial::class)],
            // Nombre del material, por ejemplo "Lectura 1".
            'titulo' => ['required', 'string', 'max:150'],
            // TODO: HU-18 tarea 3: exigir contenido en un texto y limpiar su HTML.
            'contenido' => ['nullable', 'string'],
            // TODO: HU-18 tarea 3: exigir una URL http o https en un enlace.
            'url' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'El tipo de material es obligatorio.',
            'tipo.enum' => 'El tipo debe ser texto o enlace.',
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede tener más de 150 caracteres.',
        ];
    }
}

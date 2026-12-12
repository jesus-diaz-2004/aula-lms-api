<?php

namespace App\Http\Requests\Calificaciones;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarCalificacionRequest extends FormRequest
{
    public const MAX_CARACTERES_COMENTARIOS = 5000;

    public function authorize(): bool
    {
        return $this->user()->can('calificar', $this->route('actividad')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // TODO: HU-31 T3 no pasar del puntaje máximo de la actividad ni de dos decimales.
            'puntaje' => ['required', 'numeric', 'between:0,999.99'],
            // * Es PUT: si no se mandan, los comentarios que había se borran.
            'comentarios' => ['nullable', 'string', 'max:'.self::MAX_CARACTERES_COMENTARIOS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'puntaje.required' => 'La calificación es obligatoria.',
            'puntaje.numeric' => 'La calificación debe ser un número.',
            'puntaje.between' => 'La calificación está fuera del rango permitido.',
            'comentarios.string' => 'Los comentarios deben ser texto.',
            'comentarios.max' => 'Los comentarios son demasiado largos.',
        ];
    }
}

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
            // * De 0 al puntaje máximo de la actividad, con hasta dos decimales.
            // Con bail se detiene en el primer error y sale un solo mensaje.
            'puntaje' => [
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:'.$this->route('actividad')->puntaje_maximo,
            ],
            // * Es PUT: si no se mandan, los comentarios que había se borran.
            'comentarios' => ['nullable', 'string', 'max:'.self::MAX_CARACTERES_COMENTARIOS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        // Como número, para que diga 10 y no 10.00.
        $maximo = (float) $this->route('actividad')->puntaje_maximo;

        return [
            'puntaje.required' => 'La calificación es obligatoria.',
            'puntaje.numeric' => 'La calificación debe ser un número.',
            'puntaje.decimal' => 'La calificación puede tener hasta dos decimales.',
            'puntaje.min' => 'La calificación no puede ser menor que 0.',
            'puntaje.max' => "La calificación no puede ser mayor que {$maximo}, el puntaje máximo de la actividad.",
            'comentarios.string' => 'Los comentarios deben ser texto.',
            'comentarios.max' => 'Los comentarios son demasiado largos.',
        ];
    }
}

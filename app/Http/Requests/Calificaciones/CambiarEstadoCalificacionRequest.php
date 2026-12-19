<?php

namespace App\Http\Requests\Calificaciones;

use App\Enums\EstadoCalificacion;
use App\Models\Calificacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CambiarEstadoCalificacionRequest extends FormRequest
{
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
            'estado' => [
                'required',
                Rule::in([
                    EstadoCalificacion::Borrador->value,
                    EstadoCalificacion::Publicada->value,
                ]),
            ],
        ];
    }

    /**
     * Al publicar, revisa otra vez el rango de la calificación.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // * Regresar a borrador siempre se permite.
                if ($this->estado !== EstadoCalificacion::Publicada->value) {
                    return;
                }

                $actividad = $this->route('actividad');

                $calificacion = Calificacion::where('actividad_id', $actividad->id)
                    ->where('alumno_id', $this->route('alumno')->id)
                    ->first();

                // Si no existe, el controlador responde 404.
                if ($calificacion === null) {
                    return;
                }

                // * Un borrador no bloquea el puntaje máximo: pudo bajar después de calificar.
                if ($calificacion->puntaje > $actividad->puntaje_maximo) {
                    // Como número, para que diga 10 y no 10.00.
                    $maximo = (float) $actividad->puntaje_maximo;

                    $validator->errors()->add(
                        'puntaje',
                        "La calificación es mayor que {$maximo}, el puntaje máximo actual de la actividad: corrígela antes de publicarla."
                    );
                }
            },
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

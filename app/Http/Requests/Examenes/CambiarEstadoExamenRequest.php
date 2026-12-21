<?php

namespace App\Http\Requests\Examenes;

use App\Enums\EstadoActividad;
use App\Models\Pregunta;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CambiarEstadoExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso se revisa sobre el curso al que pertenece el examen.
        return $this->user()->can('gestionarExamenes', $this->route('examen')->curso);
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
     * Reglas para poder publicar. Cada una deja su propio error, así el
     * docente ve todo lo que falta de una sola vez.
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

                $examen = $this->route('examen');

                // * Solo se revisa al publicar.
                if ($this->estado !== EstadoActividad::Publicada->value) {
                    return;
                }

                // Si ya está publicado no cambia nada, aunque ya haya cerrado.
                if ($examen->estado === EstadoActividad::Publicada) {
                    return;
                }

                $porcentajes = $examen->curso->sumaPorcentajes();

                if ($porcentajes !== 100) {
                    $validator->errors()->add(
                        'rubros',
                        "Los rubros del curso deben sumar 100% para publicar el examen; ahora suman {$porcentajes}%."
                    );
                }

                $puntos = $examen->sumaPuntos();

                // Sin preguntas no se avisa también de los puntos: es el mismo problema.
                if (Pregunta::where('actividad_id', $examen->id)->count() === 0) {
                    $validator->errors()->add(
                        'preguntas',
                        'Agrega al menos una pregunta antes de publicar el examen.'
                    );
                } elseif ($puntos !== (float) $examen->puntaje_maximo) {
                    $sumaPuntos = number_format($puntos, 2, '.', '');

                    $validator->errors()->add(
                        'puntos',
                        "Los puntos de las preguntas deben sumar {$examen->puntaje_maximo} para publicar el examen; ahora suman {$sumaPuntos}."
                    );
                }

                if ($examen->fecha_limite->isPast()) {
                    $validator->errors()->add(
                        'fecha_limite',
                        'La fecha de cierre ya pasó: cámbiala antes de publicar el examen.'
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

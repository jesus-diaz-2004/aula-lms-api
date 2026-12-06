<?php

namespace App\Http\Requests\Tareas;

use App\Enums\EstadoActividad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

                $tarea = $this->route('tarea');

                // * Solo se revisa al publicar. Regresar a borrador siempre se permite.
                if ($this->estado !== EstadoActividad::Publicada->value) {
                    return;
                }

                // Si ya está publicada no cambia nada, aunque su fecha límite ya haya pasado.
                if ($tarea->estado === EstadoActividad::Publicada) {
                    return;
                }

                $suma = $tarea->curso->sumaPorcentajes();

                if ($suma !== 100) {
                    $validator->errors()->add(
                        'rubros',
                        "Los rubros del curso deben sumar 100% para publicar la tarea; ahora suman {$suma}%."
                    );
                }

                if ($tarea->fecha_limite->isPast()) {
                    $validator->errors()->add(
                        'fecha_limite',
                        'La fecha límite ya pasó: cámbiala antes de publicar la tarea.'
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

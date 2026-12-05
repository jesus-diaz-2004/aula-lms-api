<?php

namespace App\Http\Requests\Rubros;

use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CopiarRubrosRequest extends FormRequest
{
    public function authorize(): bool
    {
        // * Aquí se revisa el curso destino; el de origen se revisa al validar.
        return $this->user()->can('gestionarRubros', $this->route('curso'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Curso del que se toman los rubros.
            'curso_origen_id' => ['required', 'integer', 'exists:cursos,id'],
            // Solo hace falta si el curso destino ya tiene rubros: confirma el reemplazo.
            'confirmar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Revisa que el curso de origen sea otro, que sea del mismo docente y que tenga rubros.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Si el id ya viene mal, no tiene caso buscar el curso.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $destino = $this->route('curso');
                $origen = Curso::find($this->curso_origen_id);

                if ($origen->id === $destino->id) {
                    $validator->errors()->add('curso_origen_id', 'El curso de origen debe ser otro curso.');

                    return;
                }

                // * Solo se copia de un curso propio.
                if ($origen->docente_id !== $this->user()->id) {
                    $validator->errors()->add('curso_origen_id', 'Solo puedes copiar los rubros de un curso donde eres el docente.');

                    return;
                }

                // ! Sin esto, copiar de un curso vacío borraría los rubros del destino.
                if (! $origen->rubros()->exists()) {
                    $validator->errors()->add('curso_origen_id', 'El curso de origen no tiene rubros para copiar.');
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
            'curso_origen_id.required' => 'El curso de origen es obligatorio.',
            'curso_origen_id.integer' => 'El curso de origen no es válido.',
            'curso_origen_id.exists' => 'El curso de origen no existe.',
            'confirmar.boolean' => 'La confirmación debe ser verdadero o falso.',
        ];
    }
}

<?php

namespace App\Http\Requests\Tareas;

use App\Rules\SeccionDelCurso;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionarTareas', $this->route('curso'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            // HTML que escribe el docente; se limpia antes de guardarse.
            'instrucciones' => ['nullable', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            'rubro_id' => [
                'required',
                'integer',
                // * Solo un rubro de este mismo curso.
                Rule::exists('rubros', 'id')->where('curso_id', $this->route('curso')->id),
            ],
            // Unidad del curso donde se muestra la tarea. Es opcional.
            'seccion_id' => ['bail', 'nullable', 'string', new SeccionDelCurso($this->route('curso')->id)],
            // Hasta 999.99, con dos decimales.
            'puntaje_maximo' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999.99'],
            'fecha_limite' => ['required', 'date'],
            'acepta_tardias' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Limpia el HTML de las instrucciones antes de que lleguen al controlador.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->instrucciones === null) {
                    return;
                }

                // ! Se guarda solo el HTML limpio: el original puede traer código malicioso.
                $limpio = LimpiadorHtml::limpiar($this->instrucciones);

                // * Son opcionales: si no queda nada después de limpiarlas, se guardan vacías.
                if (trim($limpio) === '') {
                    $limpio = null;
                }

                $this->merge(['instrucciones' => $limpio]);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede tener más de 150 caracteres.',
            'instrucciones.string' => 'Las instrucciones deben ser texto.',
            'instrucciones.max' => 'Las instrucciones son demasiado largas.',
            'rubro_id.required' => 'El rubro es obligatorio.',
            'rubro_id.integer' => 'El rubro no es válido.',
            'rubro_id.exists' => 'El rubro no pertenece a este curso.',
            'seccion_id.string' => 'La sección debe ser un id válido.',
            'puntaje_maximo.required' => 'El puntaje máximo es obligatorio.',
            'puntaje_maximo.numeric' => 'El puntaje máximo debe ser un número.',
            'puntaje_maximo.decimal' => 'El puntaje máximo puede tener hasta dos decimales.',
            'puntaje_maximo.gt' => 'El puntaje máximo debe ser mayor que 0.',
            'puntaje_maximo.max' => 'El puntaje máximo no puede ser mayor que 999.99.',
            'fecha_limite.required' => 'La fecha límite es obligatoria.',
            'fecha_limite.date' => 'La fecha límite no es una fecha válida.',
            'acepta_tardias.boolean' => 'La opción de entregas tardías debe ser verdadero o falso.',
        ];
    }
}

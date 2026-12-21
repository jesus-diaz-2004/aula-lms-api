<?php

namespace App\Http\Requests\Examenes;

use App\Models\Curso;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionarExamenes', $this->curso());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            // HTML que escribe el docente; se limpia en after().
            'instrucciones' => ['nullable', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            'rubro_id' => [
                'required',
                'integer',
                // * Solo un rubro del mismo curso.
                Rule::exists('rubros', 'id')->where('curso_id', $this->curso()->id),
            ],
            // La columna guarda hasta 999.99 con dos decimales.
            'puntaje_maximo' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999.99'],
            'abre_en' => ['required', 'date'],
            // Cuándo cierra el examen.
            'fecha_limite' => ['required', 'date', 'after:abre_en'],
            'duracion_minutos' => ['required', 'integer', 'min:1'],
            // Si no se manda, el examen permite un solo intento.
            'intentos_maximos' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'resultado_inmediato' => ['sometimes', 'boolean'],
            'mostrar_respuestas' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Revisa que la duración quepa en la ventana y limpia el HTML de las
     * instrucciones.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Con una fecha o un número mal escrito no se puede hacer la cuenta.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $abre = Carbon::parse($this->abre_en);
                $cierra = Carbon::parse($this->fecha_limite);

                // * Se compara en segundos para no perder los que sobran de un minuto.
                $segundosDeVentana = $cierra->getTimestamp() - $abre->getTimestamp();

                if ((int) $this->duracion_minutos * 60 > $segundosDeVentana) {
                    $validator->errors()->add(
                        'duracion_minutos',
                        'La duración no puede ser mayor que el tiempo entre la apertura y el cierre.'
                    );
                }
            },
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
            'puntaje_maximo.required' => 'El puntaje máximo es obligatorio.',
            'puntaje_maximo.numeric' => 'El puntaje máximo debe ser un número.',
            'puntaje_maximo.decimal' => 'El puntaje máximo puede tener hasta dos decimales.',
            'puntaje_maximo.gt' => 'El puntaje máximo debe ser mayor que 0.',
            'puntaje_maximo.max' => 'El puntaje máximo no puede ser mayor que 999.99.',
            'abre_en.required' => 'La fecha de apertura es obligatoria.',
            'abre_en.date' => 'La fecha de apertura no es una fecha válida.',
            'fecha_limite.required' => 'La fecha de cierre es obligatoria.',
            'fecha_limite.date' => 'La fecha de cierre no es una fecha válida.',
            'fecha_limite.after' => 'La fecha de cierre debe ser posterior a la de apertura.',
            'duracion_minutos.required' => 'La duración es obligatoria.',
            'duracion_minutos.integer' => 'La duración debe ser un número entero de minutos.',
            'duracion_minutos.min' => 'La duración debe ser de al menos 1 minuto.',
            'intentos_maximos.required' => 'Indica cuántos intentos permite el examen.',
            'intentos_maximos.integer' => 'Los intentos deben ser un número entero.',
            'intentos_maximos.min' => 'El examen debe permitir al menos 1 intento.',
            'intentos_maximos.max' => 'El examen no puede permitir más de 99 intentos.',
            'resultado_inmediato.required' => 'Indica si el alumno ve su resultado al terminar.',
            'resultado_inmediato.boolean' => 'La opción de resultado al terminar debe ser verdadero o falso.',
            'mostrar_respuestas.required' => 'Indica si el alumno puede ver las respuestas.',
            'mostrar_respuestas.boolean' => 'La opción de ver las respuestas debe ser verdadero o falso.',
        ];
    }

    /**
     * El curso del examen: sobre él se revisan el permiso y el rubro.
     */
    protected function curso(): Curso
    {
        return $this->route('curso');
    }
}

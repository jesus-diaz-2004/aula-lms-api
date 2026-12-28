<?php

namespace App\Http\Requests\Preguntas;

use App\Enums\TipoPregunta;
use App\Models\Actividad;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Sirve para agregar y para editar: en los dos casos se manda la pregunta completa.
 */
class GuardarPreguntaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $examen = $this->examen();

        if ($examen === null) {
            return false;
        }

        return $this->user()->can('gestionarExamenes', $examen->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoPregunta::class)],
            // HTML que escribe el docente; se limpia antes de guardarse.
            'enunciado' => ['required', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            // Mayor que 0 y hasta 999.99, con dos decimales.
            'puntos' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999.99'],
            // * Solo para opción múltiple; en verdadero o falso se ignoran.
            'opciones' => ['exclude_unless:tipo,opcion_multiple', 'required', 'list', 'min:2', 'max:6'],
            // Lo elige quien manda la petición, por ejemplo "a", "b", "c".
            'opciones.*.id' => ['exclude_unless:tipo,opcion_multiple', 'required', 'string', 'alpha_num:ascii', 'max:10', 'distinct:strict'],
            'opciones.*.texto' => ['exclude_unless:tipo,opcion_multiple', 'required', 'string', 'max:5000'],
            /** @var string|bool El id de la opción correcta, o true o false en verdadero o falso. */
            'respuesta_correcta' => ['required'],
        ];
    }

    /**
     * Revisa la respuesta correcta según el tipo y limpia el HTML.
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

                if ($this->tipo === TipoPregunta::VerdaderoFalso->value) {
                    if (! is_bool($this->respuesta_correcta)) {
                        $validator->errors()->add('respuesta_correcta', 'La respuesta correcta debe ser verdadero o falso.');
                    }

                    return;
                }

                $ids = [];

                foreach ($this->opciones as $opcion) {
                    $ids[] = $opcion['id'];
                }

                // * Al ser un solo id, la pregunta siempre tiene una sola correcta.
                if (! in_array($this->respuesta_correcta, $ids, true)) {
                    $validator->errors()->add('respuesta_correcta', 'La respuesta correcta debe ser el id de una de las opciones.');
                }
            },
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // ! Se guarda solo el HTML limpio: el original puede traer código malicioso.
                $enunciado = LimpiadorHtml::limpiar($this->enunciado);

                if (trim($enunciado) === '') {
                    $validator->errors()->add('enunciado', 'El enunciado es obligatorio.');
                }

                $opciones = [];

                if ($this->tipo === TipoPregunta::OpcionMultiple->value) {
                    foreach ($this->opciones as $indice => $opcion) {
                        $texto = LimpiadorHtml::limpiar($opcion['texto']);

                        if (trim($texto) === '') {
                            $validator->errors()->add("opciones.{$indice}.texto", 'Cada opción debe tener texto.');
                        }

                        // Solo se guardan el id y el texto, aunque manden algo más.
                        $opciones[] = [
                            'id' => $opcion['id'],
                            'texto' => $texto,
                        ];
                    }
                }

                $this->merge([
                    'enunciado' => $enunciado,
                    'opciones' => $opciones,
                ]);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'El tipo de pregunta es obligatorio.',
            'tipo.enum' => 'El tipo debe ser opcion_multiple o verdadero_falso.',
            'enunciado.required' => 'El enunciado es obligatorio.',
            'enunciado.string' => 'El enunciado debe ser texto.',
            'enunciado.max' => 'El enunciado es demasiado largo.',
            'puntos.required' => 'Los puntos son obligatorios.',
            'puntos.numeric' => 'Los puntos deben ser un número.',
            'puntos.decimal' => 'Los puntos pueden tener hasta dos decimales.',
            'puntos.gt' => 'Los puntos deben ser mayores que 0.',
            'puntos.max' => 'Los puntos no pueden ser más de 999.99.',
            'opciones.required' => 'Las opciones son obligatorias.',
            'opciones.list' => 'La lista de opciones no es válida.',
            'opciones.min' => 'La pregunta debe tener al menos 2 opciones.',
            'opciones.max' => 'La pregunta no puede tener más de 6 opciones.',
            'opciones.*.id.required' => 'Cada opción debe tener un id.',
            'opciones.*.id.string' => 'El id de la opción debe ser texto.',
            'opciones.*.id.alpha_num' => 'El id de la opción solo puede tener letras y números.',
            'opciones.*.id.max' => 'El id de la opción no puede tener más de 10 caracteres.',
            'opciones.*.id.distinct' => 'Dos opciones no pueden tener el mismo id.',
            'opciones.*.texto.required' => 'Cada opción debe tener texto.',
            'opciones.*.texto.string' => 'El texto de la opción no es válido.',
            'opciones.*.texto.max' => 'El texto de la opción es demasiado largo.',
            'respuesta_correcta.required' => 'La respuesta correcta es obligatoria.',
        ];
    }

    /**
     * Al agregar, el examen viene en la URL; al editar, se busca con la pregunta.
     */
    private function examen(): ?Actividad
    {
        if ($this->route('pregunta') !== null) {
            return $this->route('pregunta')->examen();
        }

        return $this->route('examen');
    }
}

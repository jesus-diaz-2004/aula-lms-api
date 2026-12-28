<?php

namespace App\Http\Requests\Intentos;

use App\Enums\TipoPregunta;
use App\Models\Pregunta;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Las respuestas que el alumno guarda mientras presenta el examen. Puede mandar
 * una o varias; no hace falta mandarlas todas.
 */
class GuardarRespuestasRequest extends FormRequest
{
    public function authorize(): bool
    {
        // * A otro usuario se le contesta igual que si el intento no existiera.
        if ($this->route('intento')->alumno_id !== $this->user()->id) {
            abort(404);
        }

        // ! Si lo dieron de baja del grupo, ya no puede contestar.
        return $this->user()->can('presentarExamenes', $this->route('intento')->actividad->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'respuestas' => ['required', 'list'],
            'respuestas.*.pregunta_id' => ['required', 'string', 'distinct:strict'],
            /** @var string|bool El id de la opción elegida, o true o false en verdadero o falso. */
            'respuestas.*.respuesta' => ['required'],
        ];
    }

    /**
     * Revisa que cada pregunta sea del examen y que la respuesta vaya con su tipo.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Si la lista ya viene mal, no tiene caso buscar en la base de datos.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Las preguntas del examen, por id, para buscarlas rápido.
                $preguntas = [];

                foreach (Pregunta::where('actividad_id', $this->route('intento')->actividad_id)->get() as $pregunta) {
                    $preguntas[$pregunta->id] = $pregunta;
                }

                foreach ($this->respuestas as $indice => $fila) {
                    if (! isset($preguntas[$fila['pregunta_id']])) {
                        $validator->errors()->add("respuestas.{$indice}.pregunta_id", 'La pregunta no es de este examen.');

                        continue;
                    }

                    $pregunta = $preguntas[$fila['pregunta_id']];

                    if ($pregunta->tipo === TipoPregunta::VerdaderoFalso) {
                        if (! is_bool($fila['respuesta'])) {
                            $validator->errors()->add("respuestas.{$indice}.respuesta", 'La respuesta debe ser verdadero o falso.');
                        }

                        continue;
                    }

                    $idsDeOpciones = [];

                    foreach ($pregunta->opciones as $opcion) {
                        $idsDeOpciones[] = $opcion['id'];
                    }

                    if (! in_array($fila['respuesta'], $idsDeOpciones, true)) {
                        $validator->errors()->add("respuestas.{$indice}.respuesta", 'La respuesta debe ser el id de una de las opciones.');
                    }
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
            'respuestas.required' => 'Manda al menos una respuesta.',
            'respuestas.list' => 'Las respuestas deben enviarse como una lista.',
            'respuestas.*.pregunta_id.required' => 'Cada respuesta debe decir de qué pregunta es.',
            'respuestas.*.pregunta_id.string' => 'La pregunta debe ser un id válido.',
            'respuestas.*.pregunta_id.distinct' => 'Una pregunta no puede aparecer dos veces.',
            'respuestas.*.respuesta.required' => 'Falta la respuesta de la pregunta.',
        ];
    }
}

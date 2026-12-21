<?php

namespace App\Http\Requests\Preguntas;

use App\Models\Pregunta;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReordenarPreguntasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionarExamenes', $this->route('examen')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Ids de todas las preguntas del examen, en el orden nuevo.
            'preguntas' => ['required', 'array'],
            'preguntas.*' => ['required', 'string', 'distinct:strict'],
        ];
    }

    /**
     * Revisa que la lista traiga todas las preguntas del examen y ninguna de otro.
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

                $idsDelExamen = [];

                foreach (Pregunta::where('actividad_id', $this->route('examen')->id)->get() as $pregunta) {
                    $idsDelExamen[] = (string) $pregunta->id;
                }

                // * Debe ser la lista completa: si falta una, su lugar quedaría sin definir.
                $listaCompleta = count($this->preguntas) === count($idsDelExamen);

                foreach ($this->preguntas as $id) {
                    if (! in_array($id, $idsDelExamen, true)) {
                        $listaCompleta = false;
                    }
                }

                if (! $listaCompleta) {
                    $validator->errors()->add('preguntas', 'La lista debe tener todas las preguntas del examen, sin repetir ni agregar otras.');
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
            'preguntas.required' => 'La lista de preguntas es obligatoria.',
            'preguntas.array' => 'La lista de preguntas no es válida.',
            'preguntas.*.string' => 'Cada pregunta debe ser un id válido.',
            'preguntas.*.distinct' => 'Una pregunta no puede aparecer dos veces.',
        ];
    }
}

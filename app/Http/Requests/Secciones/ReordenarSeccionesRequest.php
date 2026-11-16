<?php

namespace App\Http\Requests\Secciones;

use App\Models\Seccion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReordenarSeccionesRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-17 tarea 5: solo el docente asignado al curso puede reordenar secciones.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Ids de todas las secciones del curso, en el orden nuevo.
            'secciones' => ['required', 'array'],
            'secciones.*' => ['required', 'string', 'distinct'],
        ];
    }

    /**
     * Revisa que la lista traiga todas las secciones del curso y ninguna de otro.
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

                $curso = $this->route('curso');
                $idsDelCurso = [];

                foreach (Seccion::where('curso_id', $curso->id)->get() as $seccion) {
                    $idsDelCurso[] = (string) $seccion->id;
                }

                // * Debe ser la lista completa: si falta una, su lugar quedaría sin definir.
                $listaCompleta = count($this->secciones) === count($idsDelCurso);

                foreach ($this->secciones as $id) {
                    if (! in_array($id, $idsDelCurso, true)) {
                        $listaCompleta = false;
                    }
                }

                if (! $listaCompleta) {
                    $validator->errors()->add('secciones', 'La lista debe tener todas las secciones del curso, sin repetir ni agregar otras.');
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
            'secciones.required' => 'La lista de secciones es obligatoria.',
            'secciones.array' => 'La lista de secciones no es válida.',
            'secciones.*.string' => 'Cada sección debe ser un id válido.',
            'secciones.*.distinct' => 'Una sección no puede aparecer dos veces.',
        ];
    }
}

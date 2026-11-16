<?php

namespace App\Http\Requests\Materiales;

use App\Models\Seccion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MoverMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-18 tarea 5: solo el docente asignado al curso puede mover materiales.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Sección a la que va el material. Para reordenar dentro de la misma, se manda la suya.
            'seccion_id' => ['required', 'string'],
            // Lugar dentro de la sección (1 es el primero). Si no viene, queda al final.
            'orden' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * Revisa que la sección de destino exista y sea del mismo curso.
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

                $seccion = Seccion::find($this->seccion_id);

                // * Un material no puede pasar a otro curso, aunque sea del mismo docente.
                if ($seccion === null || $seccion->curso_id !== $this->route('material')->curso_id) {
                    $validator->errors()->add('seccion_id', 'La sección debe ser del mismo curso.');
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
            'seccion_id.required' => 'La sección es obligatoria.',
            'seccion_id.string' => 'La sección debe ser un id válido.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden debe ser 1 o mayor.',
        ];
    }
}

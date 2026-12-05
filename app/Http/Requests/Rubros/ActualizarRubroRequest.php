<?php

namespace App\Http\Requests\Rubros;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarRubroRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso se revisa sobre el curso al que pertenece el rubro.
        return $this->user()->can('gestionarRubros', $this->route('rubro')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rubro = $this->route('rubro');

        return [
            // Es PUT: se mandan los dos campos aunque solo cambie uno.
            'nombre' => [
                'required',
                'string',
                'max:100',
                // * Se ignora el mismo rubro, para poder guardarlo sin cambiar el nombre.
                Rule::unique('rubros', 'nombre')->where('curso_id', $rubro->curso_id)->ignore($rubro),
            ],
            'porcentaje' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede tener más de 100 caracteres.',
            'nombre.unique' => 'Ya existe un rubro con ese nombre en el curso.',
            'porcentaje.required' => 'El porcentaje es obligatorio.',
            'porcentaje.integer' => 'El porcentaje debe ser un número entero.',
            'porcentaje.min' => 'El porcentaje debe ser mayor que 0.',
            'porcentaje.max' => 'El porcentaje no puede ser mayor que 100.',
        ];
    }
}

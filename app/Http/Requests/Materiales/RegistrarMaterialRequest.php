<?php

namespace App\Http\Requests\Materiales;

use App\Enums\TipoMaterial;
use App\Models\Curso;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La sección está en MongoDB y el curso en PostgreSQL: se busca su curso a mano.
        $curso = Curso::find($this->route('seccion')->curso_id);

        if ($curso === null) {
            return false;
        }

        return $this->user()->can('gestionarContenido', $curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // texto o enlace. Los archivos tienen su propio endpoint.
            'tipo' => ['required', Rule::enum(TipoMaterial::class)->only([TipoMaterial::Texto, TipoMaterial::Enlace])],
            // Nombre del material, por ejemplo "Lectura 1".
            'titulo' => ['required', 'string', 'max:150'],
            // HTML del texto. Solo se pide en los de tipo texto.
            'contenido' => ['required_if:tipo,texto', 'nullable', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            // Dirección del enlace. Solo se pide en los de tipo enlace.
            'url' => ['required_if:tipo,enlace', 'nullable', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /**
     * Limpia el HTML del texto y revisa que quede algo después de limpiarlo.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->tipo !== TipoMaterial::Texto->value) {
                    return;
                }

                // ! Se guarda solo el HTML limpio: el original puede traer código malicioso.
                $limpio = LimpiadorHtml::limpiar($this->contenido);

                if (trim($limpio) === '') {
                    $validator->errors()->add('contenido', 'El texto no tiene contenido válido.');

                    return;
                }

                $this->merge(['contenido' => $limpio]);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'El tipo de material es obligatorio.',
            'tipo.enum' => 'El tipo debe ser texto o enlace.',
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede tener más de 150 caracteres.',
            'contenido.required_if' => 'El texto es obligatorio.',
            'contenido.max' => 'El texto es demasiado largo.',
            'url.required_if' => 'La URL es obligatoria.',
            'url.max' => 'La URL no puede tener más de 2048 caracteres.',
            'url.url' => 'La URL debe empezar con http:// o https://.',
        ];
    }
}

<?php

namespace App\Http\Requests\Materiales;

use App\Enums\TipoMaterial;
use App\Models\Curso;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActualizarMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El material está en MongoDB y el curso en PostgreSQL: se busca su curso a mano.
        $curso = Curso::find($this->route('material')->curso_id);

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
        // * El tipo no se cambia: lo que se pide depende del tipo que ya tiene el material.
        $material = $this->route('material');
        $esTexto = false;
        $esEnlace = false;

        // La documentación lee estas reglas sin un material en la ruta.
        if ($material !== null) {
            $esTexto = $material->tipo === TipoMaterial::Texto;
            $esEnlace = $material->tipo === TipoMaterial::Enlace;
        }

        return [
            'titulo' => ['required', 'string', 'max:150'],
            // HTML del texto. Solo se pide si el material es de tipo texto.
            'contenido' => [Rule::requiredIf($esTexto), 'nullable', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            // Dirección del enlace. Solo se pide si el material es de tipo enlace.
            'url' => [Rule::requiredIf($esEnlace), 'nullable', 'string', 'max:2048', 'url:http,https'],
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
                if ($validator->errors()->isNotEmpty() || $this->route('material')->tipo !== TipoMaterial::Texto) {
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
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede tener más de 150 caracteres.',
            'contenido.required' => 'El texto es obligatorio.',
            'contenido.max' => 'El texto es demasiado largo.',
            'url.required' => 'La URL es obligatoria.',
            'url.max' => 'La URL no puede tener más de 2048 caracteres.',
            'url.url' => 'La URL debe empezar con http:// o https://.',
        ];
    }
}

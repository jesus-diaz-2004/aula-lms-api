<?php

namespace App\Http\Requests\Secciones;

use App\Enums\EstadoMaterial;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoSeccionRequest extends FormRequest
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
            // Estado que se le pone a todos los materiales de la sección.
            'estado' => ['required', Rule::enum(EstadoMaterial::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.required' => 'El estado es obligatorio.',
            'estado.enum' => 'El estado debe ser borrador o publicado.',
        ];
    }
}

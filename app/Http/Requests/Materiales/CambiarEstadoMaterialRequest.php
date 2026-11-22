<?php

namespace App\Http\Requests\Materiales;

use App\Enums\EstadoMaterial;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoMaterialRequest extends FormRequest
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
        return [
            // publicado (lo ven los alumnos) o borrador (solo lo ve el docente).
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

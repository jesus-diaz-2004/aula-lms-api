<?php

namespace App\Http\Requests\Secciones;

use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarSeccionRequest extends FormRequest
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
            // Nombre de la unidad o tema, por ejemplo "Unidad 1".
            'titulo' => ['required', 'string', 'max:150'],
            // Mandarla en null la quita.
            'descripcion' => ['nullable', 'string'],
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
        ];
    }
}

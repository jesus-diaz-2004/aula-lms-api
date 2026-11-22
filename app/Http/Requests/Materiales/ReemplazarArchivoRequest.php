<?php

namespace App\Http\Requests\Materiales;

use App\Enums\TipoMaterial;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReemplazarArchivoRequest extends FormRequest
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
            // Mismas reglas que al subirlo: hasta 20 MB y solo los tipos permitidos.
            'archivo' => RegistrarArchivoRequest::reglasArchivo(),
        ];
    }

    /**
     * Revisa que el material sea de tipo archivo.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // * Un texto o un enlace no tienen archivo que reemplazar.
                if ($this->route('material')->tipo !== TipoMaterial::Archivo) {
                    $validator->errors()->add('archivo', 'Solo se puede reemplazar el archivo de un material de tipo archivo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return RegistrarArchivoRequest::mensajesArchivo();
    }
}

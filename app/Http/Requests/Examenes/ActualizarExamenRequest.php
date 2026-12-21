<?php

namespace App\Http\Requests\Examenes;

use App\Models\Curso;
use App\Services\LimpiadorHtml;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Los mensajes, la revisión de la duración y la limpieza del HTML son los
 * mismos que al registrar.
 */
class ActualizarExamenRequest extends RegistrarExamenRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $examen = $this->route('examen');

        // * Se escriben completas, sin copiarlas del registro, para que salgan en la documentación.
        return [
            // Es PUT: se mandan todos los campos aunque solo cambie uno.
            'titulo' => ['required', 'string', 'max:150'],
            // HTML que escribe el docente; se limpia en after().
            'instrucciones' => ['nullable', 'string', 'max:'.LimpiadorHtml::MAX_CARACTERES],
            'rubro_id' => [
                'required',
                'integer',
                // * Solo un rubro del curso del examen.
                Rule::exists('rubros', 'id')->where('curso_id', $examen->curso_id),
            ],
            // La columna guarda hasta 999.99 con dos decimales.
            'puntaje_maximo' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999.99'],
            'abre_en' => ['required', 'date'],
            // Cuándo cierra el examen.
            'fecha_limite' => ['required', 'date', 'after:abre_en'],
            'duracion_minutos' => ['required', 'integer', 'min:1'],
            'intentos_maximos' => ['required', 'integer', 'min:1', 'max:99'],
            'resultado_inmediato' => ['required', 'boolean'],
            'mostrar_respuestas' => ['required', 'boolean'],
        ];
    }

    protected function curso(): Curso
    {
        return $this->route('examen')->curso;
    }
}

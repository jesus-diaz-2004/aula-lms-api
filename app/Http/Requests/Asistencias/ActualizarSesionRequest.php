<?php

namespace App\Http\Requests\Asistencias;

use App\Enums\EstadoAsistencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActualizarSesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso es del curso: se busca el curso de la sesión.
        return $this->user()->can('registrarAsistencia', $this->route('sesion')->curso);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // * La fecha no se cambia: si el día está mal, se crea otra sesión.
            'tema' => ['sometimes', 'nullable', 'string', 'max:150'],
            // * Solo se mandan los alumnos que cambian: los demás se quedan igual.
            'asistencias' => ['sometimes', 'array'],
            'asistencias.*.alumno_id' => ['required', 'integer', 'distinct'],
            'asistencias.*.estado' => ['required', Rule::enum(EstadoAsistencia::class)],
            'asistencias.*.observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Revisa que cada alumno enviado esté en la lista de esta sesión.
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

                // * La lista se armó al crear la sesión: aquí no se agregan alumnos nuevos.
                $alumnosDeLaLista = $this->route('sesion')->asistencias()->pluck('alumno_id')->all();

                foreach ($this->input('asistencias', []) as $indice => $asistencia) {
                    if (! in_array($asistencia['alumno_id'], $alumnosDeLaLista)) {
                        $validator->errors()->add(
                            'asistencias.'.$indice.'.alumno_id',
                            'El alumno no está en la lista de esta sesión.'
                        );
                    }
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
            'tema.max' => 'El tema no puede tener más de 150 caracteres.',
            'asistencias.array' => 'Las asistencias deben enviarse como una lista.',
            'asistencias.*.alumno_id.required' => 'Falta el alumno en una de las asistencias.',
            'asistencias.*.alumno_id.integer' => 'El alumno debe indicarse con su id.',
            'asistencias.*.alumno_id.distinct' => 'Un alumno aparece más de una vez en la lista.',
            'asistencias.*.estado.required' => 'Falta el estado en una de las asistencias.',
            'asistencias.*.estado.enum' => 'El estado debe ser presente, ausente, retardo o justificado.',
            'asistencias.*.observacion.max' => 'La observación no puede tener más de 255 caracteres.',
        ];
    }
}

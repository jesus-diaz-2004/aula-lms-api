<?php

namespace App\Http\Requests\Asistencias;

use App\Enums\EstadoAsistencia;
use App\Models\GrupoAlumno;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrarSesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // * Se revisa antes de validar, para no contarle a otro docente si ya hay sesión ese día.
        return $this->user()->can('registrarAsistencia', $this->route('curso'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Día de la clase, por ejemplo 2026-11-27.
            'fecha' => [
                'required',
                'date_format:Y-m-d',
                // * Se puede registrar una clase de hoy o de días pasados, nunca futura.
                'before_or_equal:today',
                // * Una sola sesión por curso y por día.
                Rule::unique('sesiones_clase', 'fecha')->where('curso_id', $this->route('curso')->id),
            ],
            'tema' => ['nullable', 'string', 'max:150'],
            // * Solo se mandan los alumnos que no están presentes: los demás quedan presentes.
            'asistencias' => ['sometimes', 'array'],
            'asistencias.*.alumno_id' => ['required', 'integer', 'distinct'],
            'asistencias.*.estado' => ['required', Rule::enum(EstadoAsistencia::class)],
            'asistencias.*.observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Revisa que cada alumno enviado sea un alumno activo del grupo del curso.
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

                $alumnosDelGrupo = GrupoAlumno::where('grupo_id', $this->route('curso')->grupo_id)
                    ->activos()
                    ->pluck('alumno_id')
                    ->all();

                foreach ($this->input('asistencias', []) as $indice => $asistencia) {
                    // ! Sin esto se podría pasar lista a un alumno de otro grupo o dado de baja.
                    if (! in_array($asistencia['alumno_id'], $alumnosDelGrupo)) {
                        $validator->errors()->add(
                            'asistencias.'.$indice.'.alumno_id',
                            'El alumno no pertenece al grupo del curso.'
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
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'fecha.unique' => 'Ya hay una sesión registrada para este curso en esa fecha.',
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

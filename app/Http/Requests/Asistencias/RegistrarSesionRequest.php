<?php

namespace App\Http\Requests\Asistencias;

use App\Enums\EstadoAsistencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarSesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: HU-22 tarea 5 aplicar la política de acceso al curso.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // TODO: HU-22 tarea 4 fecha no futura, una sesión por día y alumnos del grupo.
        return [
            // Día de la clase, por ejemplo 2026-11-27.
            'fecha' => ['required', 'date_format:Y-m-d'],
            'tema' => ['nullable', 'string', 'max:150'],
            // * Solo se mandan los alumnos que no están presentes: los demás quedan presentes.
            'asistencias' => ['sometimes', 'array'],
            'asistencias.*.alumno_id' => ['required', 'integer', 'distinct'],
            'asistencias.*.estado' => ['required', Rule::enum(EstadoAsistencia::class)],
            'asistencias.*.observacion' => ['nullable', 'string', 'max:255'],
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

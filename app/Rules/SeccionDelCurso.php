<?php

namespace App\Rules;

use App\Models\Seccion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * La sección debe existir y ser del curso indicado.
 */
class SeccionDelCurso implements ValidationRule
{
    public function __construct(private int $cursoId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $seccion = Seccion::find($value);

        if ($seccion === null || $seccion->curso_id !== $this->cursoId) {
            $fail('La sección debe ser del mismo curso.');
        }
    }
}

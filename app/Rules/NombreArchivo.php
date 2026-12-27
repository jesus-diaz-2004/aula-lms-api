<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * El nombre original del archivo debe caber en la base de datos.
 */
class NombreArchivo implements ValidationRule
{
    // Igual que el largo de la columna entrega_archivos.nombre_original.
    private const MAX_CARACTERES = 255;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Si no es un archivo, ya lo rechaza la regla file.
        if (! $value instanceof UploadedFile) {
            return;
        }

        if (mb_strlen($value->getClientOriginalName()) > self::MAX_CARACTERES) {
            $fail('El nombre del archivo no puede tener más de '.self::MAX_CARACTERES.' caracteres.');
        }
    }
}

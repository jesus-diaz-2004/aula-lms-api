<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Limpia el HTML que escribe el docente antes de guardarlo.
 *
 * Deja solo etiquetas seguras (párrafos, listas, negritas, enlaces, imágenes...)
 * y quita todo lo que puede ejecutar código en el navegador del alumno, como
 * <script>, los atributos onclick o los enlaces javascript:.
 */
class LimpiadorHtml
{
    // * El limpiador corta el texto que pase de este largo, por eso la validación usa el mismo límite.
    public const MAX_CARACTERES = 100000;

    public static function limpiar(string $html): string
    {
        // La configuración se arma encadenando métodos: es la forma que pide la librería.
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https'])
            ->withMaxInputLength(self::MAX_CARACTERES);

        $limpiador = new HtmlSanitizer($config);

        return $limpiador->sanitize($html);
    }
}

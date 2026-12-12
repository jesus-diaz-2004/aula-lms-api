<?php

namespace App\Services;

use Symfony\Component\Mime\MimeTypes;

/**
 * Dice de qué tipo es un archivo al descargarlo.
 */
class TipoArchivo
{
    /**
     * Tipo del archivo según la extensión de su nombre original.
     *
     * No se usa el mime guardado: un .docx por dentro es un .zip y se
     * descargaría como zip.
     */
    public static function porNombre(string $nombre): string
    {
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $tipos = MimeTypes::getDefault()->getMimeTypes($extension);

        // Si la extensión no se conoce, se manda como archivo genérico.
        if (count($tipos) === 0) {
            return 'application/octet-stream';
        }

        return $tipos[0];
    }
}

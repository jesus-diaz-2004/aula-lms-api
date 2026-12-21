<?php

namespace App\Enums;

/**
 * En qué punto está el intento de un alumno en un examen. Si se agrega uno,
 * también hay que crear una migración que actualice la columna
 * intentos_examen.estado.
 */
enum EstadoIntento: string
{
    case EnCurso = 'en_curso';
    case Enviado = 'enviado';
    case Calificado = 'calificado';
}

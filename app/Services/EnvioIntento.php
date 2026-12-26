<?php

namespace App\Services;

use App\Enums\EstadoIntento;
use App\Jobs\CalificarIntento;
use App\Models\IntentoExamen;
use Illuminate\Support\Facades\DB;

/**
 * Envía un intento de examen. Lo usan el botón del alumno y el envío
 * automático, para que los dos sigan las mismas reglas.
 */
class EnvioIntento
{
    /**
     * Termina el intento con las respuestas que ya están guardadas y lo manda a
     * calificar en segundo plano.
     *
     * Devuelve el intento enviado, o null si ya se había enviado antes.
     */
    public static function enviar(IntentoExamen $intento): ?IntentoExamen
    {
        return DB::transaction(function () use ($intento) {
            // lockForUpdate espera a que termine un guardado de respuestas en
            // proceso, para que el examen no se envíe sin ellas.
            $intentoActual = IntentoExamen::whereKey($intento->id)->lockForUpdate()->first();

            if ($intentoActual->estado !== EstadoIntento::EnCurso) {
                return null;
            }

            $enviadoEn = now();
            $expiraEn = RelojIntento::expiraEn($intentoActual);

            // * Si el tiempo ya se acabó, cuenta como enviado justo al terminar.
            if ($enviadoEn->greaterThan($expiraEn)) {
                $enviadoEn = $expiraEn;
            }

            $intentoActual->estado = EstadoIntento::Enviado;
            $intentoActual->enviado_en = $enviadoEn;
            $intentoActual->save();

            // ! afterCommit espera a que el envío quede guardado. Sin esto, se podría
            // intentar calificar cuando todavía aparece en curso.
            CalificarIntento::dispatch($intentoActual)->afterCommit();

            return $intentoActual;
        });
    }
}

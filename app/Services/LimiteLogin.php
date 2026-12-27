<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Bloquea el inicio de sesión de una cuenta después de varios intentos
 * fallidos. Cada bloqueo dura más que el anterior.
 *
 * Se cuenta por cuenta y por IP: así, los errores de alguien en otra red no
 * dejan fuera al dueño de la cuenta.
 */
class LimiteLogin
{
    private const MAX_FALLOS = 5;

    // Minutos del primer bloqueo, del segundo, etc. Del último en adelante se repite el mayor.
    private const MINUTOS_DE_BLOQUEO = [1, 5, 15, 30, 60];

    // * Los fallos y los bloqueos se olvidan después de un día.
    private const SEGUNDOS_DE_MEMORIA = 86400;

    /**
     * Cuántos segundos faltan para volver a intentar. Es 0 si no está bloqueado.
     */
    public static function segundosRestantes(string $cuenta, string $ip): int
    {
        $claveBloqueo = self::clave('bloqueo', $cuenta, $ip);

        if (! RateLimiter::tooManyAttempts($claveBloqueo, 1)) {
            return 0;
        }

        return RateLimiter::availableIn($claveBloqueo);
    }

    /**
     * Cuenta un intento fallido. Al llegar al máximo, bloquea.
     */
    public static function registrarFallo(string $cuenta, string $ip): void
    {
        $claveFallos = self::clave('fallos', $cuenta, $ip);

        // hit suma uno y devuelve cuántos van.
        $fallos = RateLimiter::hit($claveFallos, self::SEGUNDOS_DE_MEMORIA);

        if ($fallos < self::MAX_FALLOS) {
            return;
        }

        // Después del bloqueo vuelve a tener todos sus intentos.
        RateLimiter::clear($claveFallos);

        $bloqueos = RateLimiter::hit(self::clave('bloqueos', $cuenta, $ip), self::SEGUNDOS_DE_MEMORIA);
        $posicion = min($bloqueos, count(self::MINUTOS_DE_BLOQUEO)) - 1;
        $minutos = self::MINUTOS_DE_BLOQUEO[$posicion];

        RateLimiter::hit(self::clave('bloqueo', $cuenta, $ip), $minutos * 60);
    }

    /**
     * Borra los fallos y los bloqueos anteriores. Se usa cuando el NIP es correcto.
     */
    public static function olvidar(string $cuenta, string $ip): void
    {
        RateLimiter::clear(self::clave('fallos', $cuenta, $ip));
        RateLimiter::clear(self::clave('bloqueos', $cuenta, $ip));
    }

    private static function clave(string $dato, string $cuenta, string $ip): string
    {
        return "login:{$dato}:{$ip}:{$cuenta}";
    }
}

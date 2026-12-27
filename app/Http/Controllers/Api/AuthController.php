<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CambiarNipRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Services\LimiteLogin;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

#[Group('Autenticación', weight: 1)]
class AuthController extends Controller
{
    /**
     * Iniciar sesión
     *
     * Devuelve un token para usar en las demás rutas. El NIP distingue
     * mayúsculas y minúsculas. Si el número de cuenta o el NIP están mal
     * responde 401 sin decir cuál falló; si la cuenta está desactivada, 403.
     *
     * Después de 5 intentos fallidos responde 429 y hay que esperar 1 minuto.
     * Si vuelve a fallar 5 veces, la espera sube a 5, 15, 30 y 60 minutos. El
     * encabezado Retry-After dice cuántos segundos faltan.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // ! Se revisa antes que el NIP: bloqueado, no entra ni con el NIP correcto.
        $segundos = LimiteLogin::segundosRestantes($request->numero_cuenta, $request->ip());

        if ($segundos > 0) {
            return $this->responderBloqueado($segundos);
        }

        $usuario = Usuario::where('numero_cuenta', $request->numero_cuenta)->first();

        if (! $usuario || ! Hash::check($request->nip, $usuario->nip_hash)) {
            // * También cuenta si la cuenta no existe, para no revelar cuáles existen.
            LimiteLogin::registrarFallo($request->numero_cuenta, $request->ip());

            return response()->json([
                'message' => 'Número de cuenta o NIP incorrectos.',
            ], 401);
        }

        LimiteLogin::olvidar($request->numero_cuenta, $request->ip());

        // Se revisa después del NIP para no revelar qué cuentas existen.
        if (! $usuario->activo) {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta a soporte.',
            ], 403);
        }

        $expiraEn = now()->addMinutes((int) config('sanctum.expiration'));
        $token = $usuario->createToken('api', ['*'], $expiraEn);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiraEn->toIso8601String(),
            'user' => new UsuarioResource($usuario),
        ]);
    }

    /**
     * Ver mi perfil
     *
     * Datos del usuario dueño del token. No recibe id: solo da el perfil
     * propio. Web y móvil lo usan para saber qué menú mostrar.
     */
    public function miPerfil(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UsuarioResource($request->user()),
        ]);
    }

    /**
     * Cambiar mi NIP
     *
     * Pide el NIP actual y el nuevo dos veces. El nuevo debe tener de 4 a 6
     * letras o números y ser distinto al actual. Cierra las demás sesiones
     * del usuario; la de este dispositivo sigue abierta.
     */
    public function cambiarNip(CambiarNipRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $tokenActual = $usuario->currentAccessToken();

        // * Las dos cosas se guardan juntas: si una falla, no se guarda ninguna.
        DB::transaction(function () use ($usuario, $request, $tokenActual) {
            // * El cast "hashed" del modelo lo guarda con hash
            $usuario->update(['nip_hash' => $request->nip]);

            // * Cierra las demás sesiones; la de este dispositivo sigue abierta.
            $usuario->tokens()->where('id', '!=', $tokenActual->id)->delete();
        });

        return response()->json([
            'message' => 'NIP actualizado.',
        ]);
    }

    /**
     * Cerrar sesión
     *
     * Revoca solo el token de esta petición, así que las sesiones en otros
     * dispositivos siguen abiertas.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada.',
        ]);
    }

    /**
     * Le dice al usuario cuántos minutos le faltan para volver a intentar.
     */
    private function responderBloqueado(int $segundos): JsonResponse
    {
        // ceil redondea hacia arriba: 61 segundos son 2 minutos.
        $minutos = (int) ceil($segundos / 60);
        $espera = "{$minutos} minutos";

        if ($minutos === 1) {
            $espera = '1 minuto';
        }

        return response()->json([
            'message' => "Demasiados intentos fallidos. Vuelve a intentarlo en {$espera}.",
        ], 429, ['Retry-After' => $segundos]);
    }
}

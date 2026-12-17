<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Cambiar la contraseña cierra todo lo demás: los tokens de la API (app de batalla), las cookies
 * de "recordarme" y, gracias al middleware AuthenticateSession, las sesiones abiertas en otros
 * dispositivos. La sesión actual, si la hay, sigue abierta con un id nuevo.
 */
class CambioContrasena
{
    public static function aplicar(Usuario $usuario, string $nueva, ?Request $request = null): void
    {
        $usuario->forceFill([
            'password' => Hash::make($nueva),
            'remember_token' => Str::random(60),
        ])->save();

        $usuario->tokens()->delete();

        if ($request && $request->hasSession() && Auth::id() === $usuario->getKey()) {
            $request->session()->regenerate();
            // AuthenticateSession compara este valor con la contraseña actual: así esta sesión sigue válida
            // y las demás (con el hash antiguo) se cierran en su próxima petición.
            $request->session()->put('password_hash_'.Auth::getDefaultDriver(), $usuario->getAuthPassword());
        }
    }
}

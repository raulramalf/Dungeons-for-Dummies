<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** Los tokens caducan: si se pierde una tablet, el acceso no es eterno. */
    private const DIAS_VALIDEZ = 30;

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $usuario = Usuario::where('email', $datos['email'])->first();

        // Se comprueba siempre un hash (aunque el usuario no exista) para no revelar por tiempo qué correos existen.
        $hash = $usuario?->password ?? '$2y$12$usesomesillystringforsalt0000000000000000000000000000';
        $correcto = Hash::check($datos['password'], $hash) && $usuario !== null;

        if (! $correcto) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        $expira = now()->addDays(self::DIAS_VALIDEZ);
        $token = $usuario->createToken($datos['device_name'] ?? 'Gestor de batalla', ['dm-battle'], $expira);

        return response()->json([
            'token' => $token->plainTextToken,
            'expira' => $expira->toIso8601String(),
            'usuario' => ['id' => $usuario->id, 'nombre' => $usuario->nombre],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json(['id' => $u->id, 'nombre' => $u->nombre]);
    }

    /** Revoca solo el token con el que se hace la petición (las demás tablets siguen conectadas). */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }
}

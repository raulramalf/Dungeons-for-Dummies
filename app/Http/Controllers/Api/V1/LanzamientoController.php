<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** La app canjea el código de un solo uso que creó la web (ver GestorController) por su sesión (token Sanctum). */
class LanzamientoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $v = $request->validate(['codigo' => ['required', 'string', 'size:48', 'alpha_num']]);
        $hash = hash('sha256', $v['codigo']);

        // Se marca como usado en la misma consulta que lo comprueba: dos canjes a la vez no pueden ganar ambos.
        $usado = DB::table('gestor_lanzamientos')->where('codigo_hash', $hash)->whereNull('usado_en')->where('expira_en', '>', now())
            ->update(['usado_en' => now(), 'updated_at' => now()]);
        $fila = $usado ? DB::table('gestor_lanzamientos')->where('codigo_hash', $hash)->first() : null;
        $usuario = $fila ? Usuario::find($fila->usuario_id) : null;
        $campana = $fila ? Campana::where('id', $fila->campana_id)->where('dungeon_master_id', $fila->usuario_id)->first() : null;
        if (! $usuario || ! $campana) {
            return response()->json(['message' => 'El enlace ha caducado o ya se usó. Vuelve a abrir la app desde tu campaña en la web.'], 401);
        }

        $expira = now()->addDays(AuthController::DIAS_VALIDEZ);
        $token = $usuario->createToken('Gestor de batalla', ['dm-battle'], $expira);

        return response()->json([
            'token' => $token->plainTextToken,
            'expira' => $expira->toIso8601String(),
            'usuario' => ['id' => $usuario->id, 'nombre' => $usuario->nombre],
            'campana' => ['id' => $campana->id, 'nombre' => $campana->nombre],
        ]);
    }
}

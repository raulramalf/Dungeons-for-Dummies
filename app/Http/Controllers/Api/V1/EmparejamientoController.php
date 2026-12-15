<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Códigos de emparejamiento para mostrar la batalla en otro dispositivo.
 *
 * El DM crea un código con su «oferta» WebRTC; el otro dispositivo lo teclea, recoge la oferta y deja su
 * «respuesta»; el DM la recoge. Cada código es de un solo uso y caduca a los 10 minutos. Desde ahí, los dos
 * dispositivos hablan directamente: por aquí nunca pasan datos de la batalla.
 */
class EmparejamientoController extends Controller
{
    private const CADUCA_MINUTOS = 10;
    private const MAX_ACTIVOS = 5;
    private const MAX_SDP = 30000;
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private function codigoValido(string $codigo): ?string
    {
        $codigo = strtoupper($codigo);

        return preg_match('/^['.self::ALFABETO.']{8}$/', $codigo) ? $codigo : null;
    }

    private function noEncontrado(): JsonResponse
    {
        return response()->json(['message' => 'Código no válido o caducado.'], 404);
    }

    private function nuevoCodigo(): string
    {
        do {
            $c = '';
            for ($i = 0; $i < 8; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (DB::table('emparejamientos')->where('codigo', $c)->exists());

        return $c;
    }

    /** DM: crea un código con su oferta. */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate(['offer' => ['required', 'string', 'max:'.self::MAX_SDP]]);
        $uid = $request->user()->id;

        DB::table('emparejamientos')->where('expira_en', '<', now())->delete();
        // Como mucho unos pocos códigos vivos por usuario: los más antiguos se descartan.
        $vivos = DB::table('emparejamientos')->where('usuario_id', $uid)->orderByDesc('id')->pluck('id');
        if ($vivos->count() >= self::MAX_ACTIVOS) {
            DB::table('emparejamientos')->whereIn('id', $vivos->slice(self::MAX_ACTIVOS - 1))->delete();
        }

        $codigo = $this->nuevoCodigo();
        DB::table('emparejamientos')->insert([
            'usuario_id' => $uid,
            'codigo' => $codigo,
            'oferta' => $datos['offer'],
            'expira_en' => now()->addMinutes(self::CADUCA_MINUTOS),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['code' => $codigo, 'expires_in' => self::CADUCA_MINUTOS * 60], 201);
    }

    /** Otro dispositivo: recoge la oferta del código (sin sesión; el código es la llave). */
    public function oferta(string $codigo): JsonResponse
    {
        $codigo = $this->codigoValido($codigo);
        $fila = $codigo ? DB::table('emparejamientos')->where('codigo', $codigo)->where('expira_en', '>', now())
            ->whereNull('respuesta')->whereNotNull('oferta')->first() : null;

        return $fila ? response()->json(['offer' => $fila->oferta]) : $this->noEncontrado();
    }

    /** Otro dispositivo: deja su respuesta. Un código solo admite una: la oferta se retira al responder. */
    public function responder(Request $request, string $codigo): JsonResponse
    {
        $datos = $request->validate(['answer' => ['required', 'string', 'max:'.self::MAX_SDP]]);
        $codigo = $this->codigoValido($codigo);
        $tocadas = $codigo ? DB::table('emparejamientos')->where('codigo', $codigo)->where('expira_en', '>', now())
            ->whereNull('respuesta')->whereNotNull('oferta')
            ->update(['respuesta' => $datos['answer'], 'oferta' => null, 'updated_at' => now()]) : 0;

        return $tocadas ? response()->json(null, 204) : $this->noEncontrado();
    }

    /** DM: ¿ha respondido ya el otro dispositivo? Al recoger la respuesta el código se borra. */
    public function respuesta(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->codigoValido($codigo);
        $fila = $codigo ? DB::table('emparejamientos')->where('codigo', $codigo)->where('usuario_id', $request->user()->id)
            ->where('expira_en', '>', now())->first() : null;
        if (! $fila) {
            return $this->noEncontrado();
        }
        if ($fila->respuesta === null) {
            return response()->json(['answer' => null]);
        }
        DB::table('emparejamientos')->where('id', $fila->id)->delete();

        return response()->json(['answer' => $fila->respuesta]);
    }
}

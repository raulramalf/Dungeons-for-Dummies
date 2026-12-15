<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ImagenRemota;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pasa por el servidor una imagen externa (p. ej. el avatar de un personaje) para que la app pueda copiarla.
 * Solo con sesión, con límite de uso y con las defensas de ImagenRemota.
 */
class ImagenController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $datos = $request->validate(['url' => ['required', 'string', 'max:800']]);
        $res = ImagenRemota::descargar($datos['url']);

        if (isset($res['error'])) {
            return response()->json(['message' => $res['error']], $res['estado']);
        }

        return response($res[0], 200, [
            'Content-Type' => $res[1],
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}

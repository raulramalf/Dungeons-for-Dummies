<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve los archivos subidos (avatares, imágenes de enemigos y de personajes) desde el disco 'public'.
 *
 * Hace falta cuando ese disco es un bucket privado (Railway): el navegador no puede leerlo directamente,
 * así que la propia app lo transmite. Los nombres de archivo son aleatorios, por lo que se cachean un año.
 */
class ArchivoController extends Controller
{
    public function mostrar(string $ruta): StreamedResponse
    {
        // Solo rutas simples dentro del disco: sin ".." ni caracteres raros.
        abort_if(str_contains($ruta, '..') || ! preg_match('#^[A-Za-z0-9_\-./]+$#', $ruta), 404);

        $disco = Storage::disk('public');
        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

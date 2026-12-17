<?php

namespace App\Http\Controllers;

use App\Support\Tema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sirve los archivos subidos (avatares, imágenes de enemigos y de personajes) desde el disco 'public'.
 *
 * Hace falta cuando ese disco es un bucket privado (Railway): el navegador no puede leerlo directamente,
 * así que la propia app lo transmite. Los nombres de archivo son aleatorios, por lo que se cachean un año.
 * Si el archivo ya no existe (p. ej. subidas antiguas borradas por Vercel) devuelve una imagen neutra en vez de
 * un 404, para no dejar imágenes rotas en la web.
 */
class ArchivoController extends Controller
{
    /** Silueta neutra, con los colores de la paleta elegida (mismos que el marcador de avatares). */
    private static function marcador(): string
    {
        [$acento, $oscuro, $oro] = Tema::colorMarcador();

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
            . '<defs><radialGradient id="g" cx="35%" cy="25%" r="90%"><stop offset="0" stop-color="' . $acento . '"/>'
            . '<stop offset="1" stop-color="' . $oscuro . '"/></radialGradient></defs><rect width="100" height="100" fill="url(#g)"/>'
            . '<circle cx="50" cy="38" r="16" fill="' . $oro . '" fill-opacity=".85"/>'
            . '<path d="M20 90c0-18 13-30 30-30s30 12 30 30z" fill="' . $oro . '" fill-opacity=".85"/></svg>';
    }

    public function mostrar(string $ruta): Response
    {
        // Solo rutas simples dentro del disco: sin ".." ni caracteres raros.
        abort_if(str_contains($ruta, '..') || ! preg_match('#^[A-Za-z0-9_\-./]+$#', $ruta), 404);

        $disco = Storage::disk('public');

        if (! $disco->exists($ruta)) {
            return response(self::marcador(), 200, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'private, max-age=300', // depende de la paleta (cookie)
                'X-Archivo-Perdido' => '1',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disco->response($ruta, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

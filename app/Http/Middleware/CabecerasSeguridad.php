<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas de la app (las estáticas de /build y /videos
 * las pone Vercel: ver scripts/vercel-build.mjs). HSTS no se pone aquí: ya lo añade Vercel.
 *
 * CSP en dos capas:
 *  - La que se aplica bloquea objetos, <base>, que la web se meta en un iframe ajeno, formularios a
 *    otros dominios y scripts de otros orígenes. Permite 'unsafe-inline' en scripts solo porque aún
 *    hay atributos onclick/onchange en las vistas; los estilos en línea (style="...") son muchos.
 *  - Una segunda, solo de informe (Report-Only), sin 'unsafe-inline' en scripts, para ver en la
 *    consola qué falta por migrar antes de endurecerla.
 *
 * Las imágenes admiten https: porque los avatares de personaje pueden ser direcciones externas.
 * Con el servidor de Vite en marcha (npm run dev) no se pone CSP: rompería la recarga en caliente.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $respuesta->headers->remove('X-Powered-By');

        $cabeceras = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'DENY',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if (! Vite::isRunningHot()) {
            $cabeceras['Content-Security-Policy'] = self::csp(scriptsEnLinea: true);
            $cabeceras['Content-Security-Policy-Report-Only'] = self::csp(scriptsEnLinea: false);
        }

        foreach ($cabeceras as $nombre => $valor) {
            if (! $respuesta->headers->has($nombre)) {
                $respuesta->headers->set($nombre, $valor);
            }
        }

        return $respuesta;
    }

    public static function csp(bool $scriptsEnLinea): string
    {
        $imagenes = ["'self'", 'data:', 'blob:', 'https:'];
        if ($bucket = config('filesystems.disks.public.url')) {
            if (str_starts_with($bucket, 'http://')) {
                $imagenes[] = rtrim($bucket, '/');
            }
        }

        // El botón «Abrir en el Gestor de batalla» es un formulario que redirige a la app: sin su origen aquí,
        // el navegador bloquea la redirección (form-action también se aplica a los destinos de redirección).
        $formularios = ["'self'"];
        $gestor = parse_url((string) config('services.gestor.url'));
        if (($gestor['scheme'] ?? '') === 'https' && ! empty($gestor['host'])) {
            $formularios[] = 'https://'.$gestor['host'].(isset($gestor['port']) ? ':'.$gestor['port'] : '');
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'".($scriptsEnLinea ? " 'unsafe-inline'" : ''),
            "style-src 'self' 'unsafe-inline'",
            'img-src '.implode(' ', $imagenes),
            "media-src 'self'",
            "font-src 'self'",
            "connect-src 'self'",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            'form-action '.implode(' ', $formularios),
            "frame-ancestors 'none'",
        ]);
    }
}

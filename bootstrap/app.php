<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\SoloAdmin;
use App\Support\Navidad;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => SoloAdmin::class]);
        // CSP, nosniff, Referrer-Policy... en todas las respuestas (web y API)
        $middleware->append(CabecerasSeguridad::class);
        // Cierra las sesiones de otros dispositivos cuando cambia la contraseña (ver App\Support\CambioContrasena).
        $middleware->web(append: [AuthenticateSession::class]);
        // Preferencia «Modo Invierno» (on/off): la escribe js/navidad.js en claro, no lleva datos.
        $middleware->encryptCookies(except: [Navidad::COOKIE]);

        // Detrás de un proxy/CDN (p. ej. Vercel) la petición llega a la app por HTTP
        // interno: sin esto asset()/url() generan http:// y el navegador bloquea el
        // CSS por contenido mixto. Se activa solo si TRUSTED_PROXIES está definido
        // ("*" o una lista de IPs separadas por comas).
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(
                at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)),
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

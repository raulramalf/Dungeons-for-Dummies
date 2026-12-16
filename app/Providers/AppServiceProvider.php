<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PostgreSQL con soporte para Neon aunque la libpq de PHP no envíe SNI (Vercel, Windows).
        $this->app->bind('db.connector.pgsql', \App\Database\NeonPostgresConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // API de la app de batalla: 5 intentos de login por minuto y por pareja correo + IP.
        RateLimiter::for('api-login', function (Request $r) {
            // El correo puede llegar como lista u objeto en una petición hostil: se trata como vacío (la validación lo rechaza después con 422).
            $correo = $r->input('email');

            return Limit::perMinute(5)->by(strtolower(is_string($correo) ? $correo : '').'|'.$r->ip());
        });

        // En Vercel el CSS/JS se publican sin hash en el nombre (SIN_HASH=1), así que el navegador puede seguir
        // usando una versión antigua tras un despliegue. Se añade ?v=<fecha del archivo> a cada recurso de Vite:
        // la URL cambia con cada despliegue y se descarga siempre la versión nueva.
        Vite::createAssetPathsUsing(function (string $path, ?bool $secure = null): string {
            $url = asset($path, $secure);
            $fichero = public_path($path);

            return is_file($fichero) ? $url . '?v=' . filemtime($fichero) : $url;
        });
    }
}

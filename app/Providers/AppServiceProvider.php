<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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

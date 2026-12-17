<?php

namespace App\Providers;

use App\Database\NeonPostgresConnector;
use App\Support\VersionRecurso;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PostgreSQL con soporte para Neon aunque la libpq de PHP no envíe SNI (Vercel, Windows).
        $this->app->bind('db.connector.pgsql', NeonPostgresConnector::class);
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

        // Contraseñas: mínimo 10 caracteres y máximo 72 (bcrypt ignora lo que pase de 72 bytes). En producción además
        // se rechazan las que aparecen en filtraciones (Have I Been Pwned, k-anonimato: solo viajan 5 caracteres del
        // hash SHA-1). Si el servicio no responde, Laravel deja pasar la contraseña en vez de bloquear el registro.
        Password::defaults(function () {
            $regla = Password::min(10)->max(72);

            return $this->app->isProduction() ? $regla->uncompromised() : $regla;
        });

        // Límites de la web. Se guardan en cache.limiter (base de datos), no en la caché general: en Vercel
        // CACHE_STORE=array se vacía en cada petición. Las claves usan el usuario cuando hay sesión y la IP si no.
        $porUsuario = fn (Request $r) => $r->user()?->getAuthIdentifier() ?? $r->ip();

        // Login web: LoginRequest ya limita a 5 por correo + IP; esto frena además probar muchos correos desde una IP.
        RateLimiter::for('login-ip', fn (Request $r) => Limit::perMinute(20)->by('login|'.$r->ip()));
        RateLimiter::for('registro', fn (Request $r) => Limit::perHour(10)->by('registro|'.$r->ip()));
        RateLimiter::for('recuperar', fn (Request $r) => [
            Limit::perMinute(3)->by('recuperar|'.$r->ip()),
            Limit::perHour(10)->by('recuperar|'.$r->ip()),
        ]);
        // Probar códigos de invitación: 10 por minuto y 30 por hora por usuario.
        RateLimiter::for('unirse', fn (Request $r) => [
            Limit::perMinute(10)->by('unirse|'.$porUsuario($r)),
            Limit::perHour(30)->by('unirse-h|'.$porUsuario($r)),
        ]);
        RateLimiter::for('publicar', fn (Request $r) => Limit::perMinute(6)->by('publicar|'.$porUsuario($r)));
        RateLimiter::for('reacciones', fn (Request $r) => Limit::perMinute(60)->by('reacciones|'.$porUsuario($r)));
        // Generar un PDF con DomPDF es caro: 10 por minuto por usuario.
        RateLimiter::for('pdf', fn (Request $r) => Limit::perMinute(10)->by('pdf|'.$porUsuario($r)));

        // En Vercel el CSS/JS se publican sin hash en el nombre (SIN_HASH=1), así que el navegador puede seguir
        // usando una versión antigua tras un despliegue. Se añade ?v=<huella del contenido> a cada recurso de Vite:
        // la URL cambia cuando cambia el archivo y se descarga siempre la versión nueva. No sirve la fecha del
        // archivo: Vercel publica todos los archivos con la misma fecha fija, así que ?v= nunca cambiaba.
        Vite::createAssetPathsUsing(fn (string $path, ?bool $secure = null): string => VersionRecurso::url($path, $secure));
    }
}

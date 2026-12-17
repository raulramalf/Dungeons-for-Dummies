<?php

namespace App\Support;

/**
 * URL de un recurso de Vite con ?v=<huella del contenido>.
 *
 * En Vercel el CSS/JS se publican sin hash en el nombre y todos los archivos tienen la misma fecha,
 * así que la versión sale del contenido: cambia el archivo, cambia la URL y el navegador baja la nueva.
 */
class VersionRecurso
{
    /** @var array<string, string> */
    private static array $huellas = [];

    public static function url(string $path, ?bool $secure = null): string
    {
        $url = asset($path, $secure);
        $fichero = public_path($path);
        if (! is_file($fichero)) {
            return $url;
        }

        return $url.'?v='.(self::$huellas[$fichero] ??= substr(hash_file('xxh128', $fichero), 0, 12));
    }
}

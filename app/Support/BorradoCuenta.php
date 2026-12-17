<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Supresión real de una cuenta (RGPD art. 17). Antes se usaba SoftDeletes: la fila, los personajes,
 * las publicaciones y las fotos seguían guardados. Ahora:
 *  - se borra la fila del usuario y, por las claves foráneas en cascada, sus personajes, campañas que dirige
 *    (con sesiones y notas), enemigos, objetos, publicaciones, comentarios, likes, salas y emparejamientos;
 *  - se borran sus tokens de la API, sus enlaces de restablecimiento y sus sesiones en base de datos;
 *  - se borran del bucket su avatar y las imágenes de sus personajes, enemigos y objetos.
 * Las razas y clases homebrew ya publicadas se conservan sin autor (creada_por pasa a NULL).
 */
class BorradoCuenta
{
    public static function ejecutar(Usuario $usuario): void
    {
        $archivos = self::archivos($usuario);

        DB::transaction(function () use ($usuario) {
            $usuario->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
            DB::table('sessions')->where('user_id', $usuario->getKey())->delete();
            $usuario->forceDelete();
        });

        // Fuera de la transacción: si el bucket falla, los datos ya están borrados y queda constancia en el log.
        try {
            if ($archivos) {
                Storage::disk('public')->delete($archivos);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Rutas de archivos propios en el disco 'public' (las URL externas no son nuestras y se ignoran). */
    public static function archivos(Usuario $usuario): array
    {
        $rutas = [$usuario->avatar];

        foreach (DB::table('personajes')->where('usuario_id', $usuario->getKey())->get(['avatar', 'imagenes_personaje', 'imagenes_armas']) as $p) {
            $rutas[] = $p->avatar;
            foreach (['imagenes_personaje', 'imagenes_armas'] as $campo) {
                $lista = json_decode($p->$campo ?? '[]', true);
                $rutas = array_merge($rutas, is_array($lista) ? $lista : []);
            }
        }
        $rutas = array_merge(
            $rutas,
            DB::table('enemigos')->where('usuario_id', $usuario->getKey())->pluck('imagen')->all(),
            DB::table('objetos')->where('usuario_id', $usuario->getKey())->pluck('imagen')->all(),
        );

        return array_values(array_unique(array_filter($rutas, fn ($r) => is_string($r) && $r !== ''
            && ! preg_match('#^(https?:)?//#i', $r) && ! str_contains($r, '..'))));
    }
}

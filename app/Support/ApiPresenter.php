<?php

namespace App\Support;

use App\Models\Enemigo;
use App\Models\Personaje;
use App\Models\Sesion;
use Illuminate\Support\Facades\Storage;

/**
 * Da forma a los datos que consume la app «Gestor de batalla».
 *
 * Solo devuelve lo que hace falta para llevar un combate (nada de contraseñas, correos de otros usuarios ni
 * historias de personajes) y siempre con tipos estables: números como enteros, imágenes como URL absolutas o null.
 */
class ApiPresenter
{
    /** Modificador de característica: 14 → 2, 7 → -2. */
    public static function modificador(?int $puntuacion): int
    {
        return (int) floor((($puntuacion ?? 10) - 10) / 2);
    }

    /**
     * PG como número a partir del texto del bestiario:
     *  "22 (3d8 + 9)" → 22 · "22" → 22 · "5d8+10" → 32 (media de los dados + bonificador).
     */
    public static function pgMedios(?string $texto): int
    {
        $t = trim((string) $texto);

        if (preg_match('/^(\d+)\s*(?:\(|$)/', $t, $m)) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/(\d+)\s*d\s*(\d+)\s*(?:([+-])\s*(\d+))?/i', $t, $m)) {
            $media = intdiv((int) $m[1] * ((int) $m[2] + 1), 2);
            $bono = isset($m[4]) ? ($m[3] === '-' ? -1 : 1) * (int) $m[4] : 0;

            return max(1, $media + $bono);
        }

        return 1;
    }

    /** URL absoluta de un archivo subido, o null si no hay (o si el avatar cae al marcador SVG). */
    public static function urlArchivo(?string $ruta): ?string
    {
        if (! $ruta) {
            return null;
        }

        $url = str_starts_with($ruta, 'http') ? $ruta : Storage::disk('public')->url($ruta);

        return str_starts_with($url, '/') ? url($url) : $url;
    }

    public static function enemigo(Enemigo $e): array
    {
        return [
            'id' => $e->id,
            'nombre' => $e->nombre,
            'tipo' => $e->tipo,
            'tamano' => $e->{'tamaño'},
            'cr' => $e->cr_texto,
            'pg' => self::pgMedios($e->puntos_de_golpe),
            'pg_texto' => $e->puntos_de_golpe,
            'ca' => (int) $e->clase_de_armadura,
            'iniciativa' => self::modificador($e->destreza),
            'velocidad' => $e->velocidad,
            'es_boss' => (bool) $e->es_boss,
            'carpeta_id' => $e->carpeta_id,
            'imagen_url' => self::urlArchivo($e->imagen),
        ];
    }

    public static function personaje(Personaje $p): array
    {
        $est = $p->estadisticas;

        return [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'clase' => $p->clase?->nombre,
            'raza' => $p->raza?->nombre,
            'nivel' => (int) $p->nivel,
            'pg_actuales' => (int) ($est?->pg_actuales ?? 0),
            'pg_maximos' => (int) ($est?->pg_maximos ?? 0),
            'pg_temporales' => (int) ($est?->pg_temporales ?? 0),
            'ca' => (int) ($est?->clase_de_armadura ?? 10),
            'iniciativa' => (int) ($est?->iniciativa ?? self::modificador($est?->destreza)),
            'avatar_url' => self::urlArchivo($p->avatar),
        ];
    }

    public static function sesion(Sesion $s): array
    {
        return [
            'id' => $s->id,
            'numero_sesion' => (int) $s->numero_sesion,
            'titulo' => $s->titulo,
            'estado' => $s->estado,
            'fecha_sesion' => $s->fecha_sesion?->toIso8601String(),
            'duracion_minutos' => $s->duracion_minutos,
            'tiene_resumen' => filled($s->resumen),
        ];
    }
}

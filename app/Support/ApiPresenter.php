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


    /**
     * Texto legible de un campo libre del bestiario o de la ficha. En la base de datos esos campos son JSON
     * pero se guardan como texto, una lista de textos o una lista de {nombre, descripcion}: se normalizan todos.
     */
    public static function texto(mixed $v, int $max = 1800): ?string
    {
        if (is_string($v)) {
            $t = trim($v);
            $d = json_decode($t, true);
            if ($t !== '' && json_last_error() === JSON_ERROR_NONE && (is_array($d) || is_string($d))) {
                $v = $d;
            } else {
                $v = $t;
            }
        }

        if (is_array($v)) {
            $lineas = [];
            foreach ($v as $k => $item) {
                if (is_array($item)) {
                    $nombre = trim((string) ($item['nombre'] ?? $item['name'] ?? ''));
                    $desc = trim((string) ($item['descripcion'] ?? $item['texto'] ?? $item['desc'] ?? ''));
                    $linea = trim($nombre !== '' && $desc !== '' ? "$nombre. $desc" : $nombre.$desc);
                } elseif (is_string($item) || is_numeric($item)) {
                    $linea = trim((is_string($k) ? "$k: " : '').$item);
                } else {
                    $linea = '';
                }
                if ($linea !== '') {
                    $lineas[] = $linea;
                }
            }
            $v = implode("\n", $lineas);
        }

        $t = is_string($v) ? trim($v) : '';

        return $t === '' ? null : mb_substr($t, 0, $max);
    }

    /** «Espada larga +5 · 1d8+3 cortante» por línea, a partir de la lista de ataques de la ficha. */
    public static function ataques(mixed $raw): ?string
    {
        $lista = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($lista)) {
            return null;
        }
        $lineas = [];
        foreach ($lista as $a) {
            if (! is_array($a) || trim((string) ($a['nombre'] ?? '')) === '') {
                continue;
            }
            $bonif = trim((string) ($a['bonificador'] ?? ''));
            $dano = trim((string) ($a['daño'] ?? ''));
            $lineas[] = trim($a['nombre'].($bonif !== '' ? " $bonif" : '').($dano !== '' ? " · $dano" : ''));
        }

        return $lineas ? implode("\n", $lineas) : null;
    }

    /** Secciones de ficha [{t: título, x: texto}] sin las vacías, para mostrar en el combate. */
    public static function secciones(array $pares): array
    {
        $out = [];
        foreach ($pares as $titulo => $texto) {
            $t = is_string($texto) ? self::texto($texto) : $texto;
            if ($t !== null && $t !== '') {
                $out[] = ['t' => $titulo, 'x' => $t];
            }
        }

        return array_slice($out, 0, 12);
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
            'ficha' => self::secciones([
                'Rasgos especiales' => $e->rasgos_especiales,
                'Acciones' => $e->acciones,
                'Acciones adicionales' => $e->acciones_adicionales,
                'Reacciones' => $e->reacciones,
                'Acciones legendarias' => $e->acciones_legendarias,
                'Resistencias' => $e->resistencias,
                'Inmunidades' => $e->{'inmunidades_daño'},
                'Vulnerabilidades' => $e->vulnerabilidades,
                'Sentidos' => $e->sentidos,
            ]),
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
            'ficha' => self::secciones([
                'Ataques' => self::ataques($p->ataques),
                'Trucos' => $p->relationLoaded('trucos') ? $p->trucos->pluck('nombre')->implode(', ') : null,
                'Dotes' => $p->relationLoaded('dotes') ? $p->dotes->pluck('nombre')->implode(', ') : null,
            ]),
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

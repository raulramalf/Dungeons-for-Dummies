<?php

namespace App\Support;

use App\Models\Clase;
use App\Models\Conjuro;
use App\Models\Subclase;
use App\Models\Enemigo;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Raza;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copia lo publicado en el Tablón a la colección de quien lo guarda.
 * La copia es independiente: el autor puede cambiar o borrar el original.
 */
class GuardarPublicacion
{
    /** Devuelve la URL donde ha quedado la copia. */
    public static function para(object $original, int $usuarioId): string
    {
        return DB::transaction(fn () => match (true) {
            $original instanceof Raza, $original instanceof Clase => self::homebrew($original, $usuarioId) ? route('homebrew.index') : '',
            $original instanceof Subclase => self::subclase($original, $usuarioId),
            $original instanceof Conjuro => self::conjuro($original, $usuarioId),
            $original instanceof Objeto => self::objeto($original, $usuarioId),
            $original instanceof Enemigo => self::enemigo($original, $usuarioId),
            $original instanceof Personaje => self::personaje($original, $usuarioId),
        });
    }

    /** Nunca se hereda el visto bueno de una campaña ni el de «global». */
    private static function homebrew(Raza|Clase $original, int $usuarioId): Raza|Clase
    {
        $copia = $original->replicate(['estado', 'campana_id', 'creada_por']);
        $copia->estado = $original->estado === 'borrador' ? 'borrador' : 'privada';
        $copia->creada_por = $usuarioId;
        if ($original instanceof Raza) {
            $copia->imagen = self::archivo($original->imagen, 'razas');
        }
        $copia->save();

        if ($original instanceof Clase) {
            foreach ($original->subclases()->whereNull('estado')->get() as $subclase) {
                $sub = $subclase->replicate();
                $sub->clase_id = $copia->id;
                $sub->save();
            }
        }

        return $copia;
    }

    private static function subclase(Subclase $original, int $usuarioId): string
    {
        $copia = self::propia($original, $usuarioId);
        // Si es de una clase que no puedo ver, me llevo también la clase
        if (! Clase::visiblesPara($usuarioId)->whereKey($original->clase_id)->exists()) {
            $copia->clase_id = self::homebrew($original->clase, $usuarioId)->id;
        }
        $copia->save();

        return route('homebrew.index');
    }

    private static function conjuro(Conjuro $original, int $usuarioId): string
    {
        self::propia($original, $usuarioId)->save();

        return route('homebrew.index');
    }

    /** Copia privada (sin guardar) de una subclase o un hechizo. */
    private static function propia(Subclase|Conjuro $original, int $usuarioId): Subclase|Conjuro
    {
        $copia = $original->replicate(['estado', 'campana_id', 'creada_por']);
        $copia->estado = $original->estado === 'borrador' ? 'borrador' : 'privada';
        $copia->creada_por = $usuarioId;

        return $copia;
    }

    private static function objeto(Objeto $original, int $usuarioId): string
    {
        $copia = $original->replicate();
        $copia->usuario_id = $usuarioId;
        $copia->imagen = self::archivo($original->imagen, 'objetos');
        $copia->save();

        return route('homebrew.index');
    }

    private static function enemigo(Enemigo $original, int $usuarioId): string
    {
        $copia = $original->replicate();
        $copia->usuario_id = $usuarioId;
        $copia->carpeta_id = null;
        $copia->visible_jugadores = false;
        $copia->imagen = self::archivo($original->imagen, 'enemigos');
        $copia->save();

        return route('enemigos.index');
    }

    private static function personaje(Personaje $original, int $usuarioId): string
    {
        $copia = $original->replicate();
        $copia->usuario_id = $usuarioId;
        $copia->avatar = self::archivo($original->avatar, 'avatars');
        $copia->imagenes_personaje = null;
        $copia->imagenes_armas = null;
        $copia->carpeta_id = null;

        // Si usa homebrew que yo no puedo ver, me llevo mi propia copia (así el autor puede borrar el suyo)
        if ($original->raza && ! Raza::visiblesPara($usuarioId)->whereKey($original->raza_id)->exists()) {
            $copia->raza_id = self::homebrew($original->raza, $usuarioId)->id;
        }
        if ($original->clase && ! Clase::visiblesPara($usuarioId)->whereKey($original->clase_id)->exists()) {
            $clase = self::homebrew($original->clase, $usuarioId);
            $copia->clase_id = $clase->id;
            $copia->subclase_id = $original->subclase
                ? $clase->subclases()->where('nombre', $original->subclase->nombre)->value('id')
                : null;
        }
        // Lo mismo con la subclase homebrew
        $sub = $original->subclase;
        if ($sub?->estado && ! Subclase::visiblesPara($usuarioId)->whereKey($sub->id)->exists()) {
            $nueva = self::propia($sub, $usuarioId);
            $nueva->clase_id = $copia->clase_id;
            $nueva->save();
            $copia->subclase_id = $nueva->id;
        }
        $copia->save();

        if ($original->estadisticas) {
            $estadisticas = $original->estadisticas->replicate();
            $estadisticas->personaje_id = $copia->id;
            $estadisticas->pg_actuales = $estadisticas->pg_maximos;
            $estadisticas->save();
        }
        foreach ([...$original->equipo, ...$original->trucos] as $hijo) {
            $nuevo = $hijo->replicate();
            $nuevo->personaje_id = $copia->id;
            $conjuro = $hijo instanceof \App\Models\Truco && $hijo->conjuro_id ? Conjuro::find($hijo->conjuro_id) : null;
            if ($conjuro?->estado && ! Conjuro::visiblesPara($usuarioId)->whereKey($conjuro->id)->exists()) {
                $suyo = self::propia($conjuro, $usuarioId);
                $suyo->save();
                $nuevo->conjuro_id = $suyo->id;
            }
            $nuevo->save();
        }
        $copia->dotes()->sync($original->dotes->pluck('id'));

        return route('personajes.index');
    }

    /** Copia propia del archivo (borrar uno no debe dejar al otro sin imagen). */
    private static function archivo(?string $ruta, string $carpeta): ?string
    {
        if (! $ruta || str_starts_with($ruta, 'http')) {
            return $ruta;
        }
        $disco = Storage::disk('public');
        if (! $disco->exists($ruta)) {
            return null;
        }
        $destino = $carpeta . '/' . Str::random(40) . '.' . pathinfo($ruta, PATHINFO_EXTENSION);
        $disco->copy($ruta, $destino);

        return $destino;
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\Publicacion;

/** Lo que se puede compartir en el Tablón. Al borrarlo desaparece su publicación. */
trait EsPublicable
{
    public static function bootEsPublicable(): void
    {
        static::deleted(fn ($modelo) => $modelo->publicacion()->first()?->delete());
    }

    public function publicacion()
    {
        return $this->morphOne(Publicacion::class, 'publicable');
    }
}

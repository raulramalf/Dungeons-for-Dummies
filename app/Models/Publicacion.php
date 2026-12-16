<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Publicacion extends Model
{
    protected $table = 'publicaciones';

    protected $fillable = ['usuario_id'];

    /** Tipos que admite el Tablón: clave de la URL → [modelo, etiqueta]. */
    public const TIPOS = [
        'raza' => [Raza::class, 'Raza'],
        'clase' => [Clase::class, 'Clase'],
        'subclase' => [Subclase::class, 'Subclase'],
        'conjuro' => [Conjuro::class, 'Hechizo'],
        'objeto' => [Objeto::class, 'Objeto'],
        'enemigo' => [Enemigo::class, 'Enemigo'],
        'personaje' => [Personaje::class, 'Personaje'],
    ];

    protected static function booted(): void
    {
        static::deleted(fn (Publicacion $p) => $p->likes()->delete());
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function publicable()
    {
        return $this->morphTo();
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function getTipoAttribute(): string
    {
        foreach (self::TIPOS as $clave => [$modelo]) {
            if ($modelo === $this->publicable_type) {
                return $clave;
            }
        }

        return '';
    }
}

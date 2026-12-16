<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarpetaEnemigo extends Model
{
    protected $table = 'carpetas_enemigos';

    /**
     * Colores predefinidos: clave => nombre (tonos en css/pages/enemigos.css; sin color, amarillo).
     * La columna admite además un color propio como «#rrggbb».
     */
    public const COLORES = [
        '' => 'Amarillo', 'naranja' => 'Naranja', 'rojo' => 'Rojo', 'rosa' => 'Rosa',
        'violeta' => 'Violeta', 'azul' => 'Azul', 'verde' => 'Verde', 'gris' => 'Gris',
        'lima' => 'Lima', 'turquesa' => 'Turquesa', 'marron' => 'Marrón', 'blanco' => 'Blanco',
    ];

    protected $fillable = ['usuario_id', 'nombre', 'boss_id', 'color'];

    public function colorPropio(): ?string
    {
        return str_starts_with((string) $this->color, '#') ? $this->color : null;
    }

    /** Variables CSS de la carpeta cuando el color es propio. */
    public function estiloColor(): ?string
    {
        $hex = $this->colorPropio();

        return $hex ? "--fol: {$hex}; --fol-claro: color-mix(in srgb, {$hex} 78%, #fff); --fol-dorso: color-mix(in srgb, {$hex} 82%, #000);" : null;
    }

    /** Sobre un color propio oscuro el rótulo va en claro. */
    public function esOscura(): bool
    {
        if (! $hex = $this->colorPropio()) {
            return false;
        }
        [$r, $g, $b] = array_map(function (string $canal) {
            $v = hexdec($canal) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b < 0.2;
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /** Boss al que pertenece la carpeta (opcional). */
    public function boss()
    {
        return $this->belongsTo(Enemigo::class, 'boss_id');
    }

    public function enemigos()
    {
        return $this->hasMany(Enemigo::class, 'carpeta_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campana extends Model
{
    use SoftDeletes;

    protected $table = 'campanas';

    protected $fillable = [
        'dungeon_master_id', 'nombre', 'descripcion', 'ambientacion',
        'estado', 'nivel_inicial', 'nivel_maximo', 'imagen', 'notas_dm',
        'codigo_invitacion', 'tema',
    ];

    protected $casts = [
        'notas_dm' => 'string',
    ];

    public function dungeonMaster()
    {
        return $this->belongsTo(Usuario::class, 'dungeon_master_id');
    }

    public function personajes()
    {
        return $this->belongsToMany(Personaje::class, 'personaje_campana');
    }

    public function sesiones()
    {
        return $this->hasMany(Sesion::class);
    }

    public function enemigos()
    {
        return $this->belongsToMany(Enemigo::class, 'campana_enemigo')
                    ->withPivot('visible_jugadores', 'notas_dm', 'carpeta_campana_id')
                    ->withTimestamps();
    }

    /** Carpetas en las que el máster agrupa los enemigos. */
    public function carpetas()
    {
        return $this->hasMany(CarpetaCampana::class)->orderBy('orden')->orderBy('id');
    }

    /** Armas y objetos homebrew que el máster ha puesto en la campaña. */
    public function objetos()
    {
        return $this->belongsToMany(Objeto::class, 'campana_objeto')->withPivot('visible_jugadores')->withTimestamps()->orderBy('nombre');
    }

    public static function generarCodigo(): string
    {
        // 8 caracteres de un alfabeto sin confusiones (sin 0/O ni 1/I/L): 31^8 ≈ 8,5·10^11 combinaciones.
        // Los códigos antiguos de 6 caracteres siguen valiendo.
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $codigo = '';
            for ($i = 0; $i < 8; $i++) {
                $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
        } while (self::where('codigo_invitacion', $codigo)->exists());

        return $codigo;
    }

    public function usuarios()
    {
        return $this->belongsToMany(Usuario::class, 'campana_usuario', 'campana_id', 'usuario_id')
                    ->withPivot('rol')
                    ->withTimestamps();
    }

    public function notas()
    {
        return $this->hasMany(NotaCampana::class);
    }
}
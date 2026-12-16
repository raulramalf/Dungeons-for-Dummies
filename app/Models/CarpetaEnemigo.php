<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarpetaEnemigo extends Model
{
    protected $table = 'carpetas_enemigos';

    use Concerns\ColorDeCarpeta;

    protected $fillable = ['usuario_id', 'nombre', 'boss_id', 'color'];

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

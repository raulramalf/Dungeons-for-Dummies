<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarpetaPersonaje extends Model
{
    use Concerns\ColorDeCarpeta;

    protected $table = 'carpetas_personajes';

    protected $fillable = ['usuario_id', 'nombre', 'color'];
}

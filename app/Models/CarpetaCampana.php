<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarpetaCampana extends Model
{
    protected $table = 'carpetas_campana';

    protected $fillable = ['campana_id', 'nombre', 'orden'];
}

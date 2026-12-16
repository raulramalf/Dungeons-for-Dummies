<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subclase extends Model
{
    use \App\Models\Concerns\EsHomebrew;
    use \App\Models\Concerns\EsPublicable;

    protected $table = 'subclases';

    protected $fillable = [
        'clase_id', 'nombre', 'descripcion',
        'nivel_disponible', 'rasgos', 'edicion',
    ];

    protected $casts = [
        'rasgos' => 'array',
    ];

    public function clase()
    {
        return $this->belongsTo(Clase::class);
    }

    public function personajes()
    {
        return $this->hasMany(Personaje::class);
    }
}
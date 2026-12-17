<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TiradaLoteria extends Model
{
    protected $table = 'tiradas_loteria';

    protected $fillable = ['usuario_id', 'dados', 'rareza', 'marco'];

    protected $casts = ['dados' => 'array'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

<?php

namespace App\Models;

use App\Support\Marcos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un marco de la colección de un usuario (veces = cuántas veces le ha tocado). */
class MarcoUsuario extends Model
{
    protected $table = 'marcos_usuario';

    protected $fillable = ['usuario_id', 'marco', 'veces'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function datos(): ?array
    {
        return Marcos::buscar($this->marco);
    }
}

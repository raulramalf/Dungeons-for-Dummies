<?php

namespace App\Models;

use App\Support\Avatar;
use App\Support\Marcos;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    /**
     * Solo lo que el propio usuario puede cambiar. `rol`, `email_verified_at` y `remember_token`
     * quedan fuera a propósito: así un `create()`/`fill()` con datos de la petición nunca puede
     * convertir a nadie en admin. Se asignan a mano (`$usuario->rol = ...`) o con forceFill().
     */
    protected $fillable = [
        'nombre',
        'email',
        'password',
        'avatar',
        'ultimo_acceso',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email',
        'rol',
        'email_verified_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'privacidad_aceptada_at' => 'datetime',
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    // Relaciones
    public function personajes()
    {
        return $this->hasMany(Personaje::class, 'usuario_id');
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    public function perfil()
    {
        return $this->hasOne(Perfil::class);
    }

    public function campanasComoDM()
    {
        return $this->hasMany(Campana::class, 'dungeon_master_id');
    }

    // URL del avatar (o marcador local con la inicial si no hay imagen)
    public function getAvatarUrlAttribute(): string
    {
        return Avatar::url($this->avatar, (string) $this->nombre);
    }

    /** Marcos de la lotería que tiene el usuario. */
    public function marcos(): HasMany
    {
        return $this->hasMany(MarcoUsuario::class, 'usuario_id');
    }

    /** ¿Tiene ese marco y es del tipo pedido (perfil o personaje)? */
    public function tieneMarco(string $marco, string $tipo): bool
    {
        $datos = Marcos::buscar($marco);

        return $datos !== null && $datos['tipo'] === $tipo && $this->marcos()->where('marco', $marco)->exists();
    }
}

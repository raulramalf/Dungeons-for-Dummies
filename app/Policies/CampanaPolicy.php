<?php

namespace App\Policies;

use App\Models\Campana;
use App\Models\Usuario;

/**
 * Quién puede ver y manejar una campaña.
 *
 * - Ver: su máster o un jugador unido a ella (tabla campana_usuario).
 * - Gestionar (sesiones, notas, enemigos, objetos, carpetas, expulsar): solo su máster.
 *
 * Los controladores responden 404 (no 403) cuando no se puede ver: así no se revela
 * qué ids de campaña existen.
 */
class CampanaPolicy
{
    public function view(Usuario $usuario, Campana $campana): bool
    {
        return $this->esMaster($usuario, $campana) || $this->esMiembro($usuario, $campana);
    }

    public function manage(Usuario $usuario, Campana $campana): bool
    {
        return $this->esMaster($usuario, $campana);
    }

    public function esMaster(Usuario $usuario, Campana $campana): bool
    {
        return (int) $campana->dungeon_master_id === (int) $usuario->id;
    }

    public function esMiembro(Usuario $usuario, Campana $campana): bool
    {
        return $campana->usuarios()->where('usuarios.id', $usuario->id)->exists();
    }
}

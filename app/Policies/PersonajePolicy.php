<?php

namespace App\Policies;

use App\Models\Campana;
use App\Models\Personaje;
use App\Models\Usuario;

/**
 * Quién puede ver y modificar un personaje.
 *
 * - Modificar (ficha, equipo, conjuros, dotes, monedas, imágenes, exportar): solo su dueño.
 * - Ver dentro de una campaña: su dueño, el máster de esa campaña o un jugador de esa campaña,
 *   siempre que el personaje esté en ella. La historia solo la ven el dueño, el máster o,
 *   si el dueño la hizo visible (personaje_campana.historia_visible), el resto de jugadores.
 */
class PersonajePolicy
{
    public function update(Usuario $usuario, Personaje $personaje): bool
    {
        return (int) $personaje->usuario_id === (int) $usuario->id;
    }

    public function viewInCampana(Usuario $usuario, Personaje $personaje, ?Campana $campana): bool
    {
        if ($this->update($usuario, $personaje)) {
            return true;
        }

        if (! $campana || ! $campana->personajes()->where('personajes.id', $personaje->id)->exists()) {
            return false;
        }

        return (new CampanaPolicy)->view($usuario, $campana);
    }

    public function verHistoria(Usuario $usuario, Personaje $personaje, ?Campana $campana): bool
    {
        if ($this->update($usuario, $personaje)) {
            return true;
        }

        if (! $campana) {
            return false;
        }

        if ((new CampanaPolicy)->esMaster($usuario, $campana)) {
            return true;
        }

        return (bool) $campana->personajes()->where('personajes.id', $personaje->id)
            ->value('personaje_campana.historia_visible');
    }
}

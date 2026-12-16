<?php

namespace App\Models\Concerns;

use App\Models\Campana;
use Illuminate\Database\Eloquent\Builder;

/** Visibilidad del contenido homebrew (razas y clases). */
trait EsHomebrew
{
    public static function campanasDe(int $usuarioId): Builder
    {
        return Campana::where(fn ($q) => $q->where('dungeon_master_id', $usuarioId)
            ->orWhereHas('usuarios', fn ($u) => $u->where('usuario_id', $usuarioId)));
    }

    /**
     * Lo que un usuario puede elegir: lo global, lo suyo ya completo y lo aprobado en sus campañas.
     * $incluir añade ids concretos (lo que ya lleva puesto un personaje).
     */
    public function scopeVisiblesPara(Builder $query, int $usuarioId, array $incluir = []): void
    {
        $query->where(fn ($q) => $q->whereNull('estado')
            ->orWhere('estado', 'global') // aprobado por un admin para todo el mundo
            ->orWhere(fn ($m) => $m->where('creada_por', $usuarioId)->where('estado', '!=', 'borrador'))
            ->orWhere(fn ($c) => $c->where('estado', 'campana')
                ->whereIn('campana_id', self::campanasDe($usuarioId)->select('id')))
            ->orWhereIn($this->getTable() . '.id', array_filter($incluir)));
    }

    /** Grupo en el selector. */
    public function origenPara(int $usuarioId): string
    {
        return match (true) {
            // Las que crea un admin desde «Clases» cuentan como de la comunidad
            $this->estado === null && ! $this->personalizada => 'Oficiales',
            $this->estado === null => 'Comunidad',
            $this->estado === 'global' => 'Comunidad',
            (int) $this->creada_por === $usuarioId => 'Mías',
            default => 'De mi campaña',
        };
    }

    public function campana()
    {
        return $this->belongsTo(Campana::class, 'campana_id');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\CarpetaEnemigo;
use App\Models\Enemigo;
use App\Support\Avatar;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/** Rastreador de combate. El estado del combate vive en el navegador (localStorage). */
class CombateController extends Controller
{
    public function index()
    {
        $modificador = fn ($puntuacion) => (int) floor((($puntuacion ?? 10) - 10) / 2);

        $enemigos = Enemigo::where('usuario_id', Auth::id())->orderBy('nombre')->get()->map(fn ($e) => [
            'id' => $e->id,
            'nombre' => $e->nombre,
            'img' => $e->imagen ? Storage::disk('public')->url($e->imagen) : null,
            'boss' => (bool) $e->es_boss,
            'carpeta' => $e->carpeta_id,
            'mod' => $modificador($e->destreza),
            'pg' => (int) $e->puntos_de_golpe, // "22 (3d8 + 9)" → 22
            'ca' => $e->clase_de_armadura,
        ]);

        $carpetas = CarpetaEnemigo::where('usuario_id', Auth::id())->orderBy('nombre')->get(['id', 'nombre']);

        // Solo personajes de campañas que diriges
        $campanas = Campana::where('dungeon_master_id', Auth::id())->with('personajes.estadisticas')->orderBy('nombre')->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'personajes' => $c->personajes->map(fn ($p) => [
                    'nombre' => $p->nombre,
                    'img' => $p->avatar ? Avatar::url($p->avatar, $p->nombre) : null,
                    'mod' => $p->estadisticas?->iniciativa ?? $modificador($p->estadisticas?->destreza),
                    'pg' => $p->estadisticas?->pg_actuales ?? 0,
                    'pgMax' => $p->estadisticas?->pg_maximos ?? 0,
                    'ca' => $p->estadisticas?->clase_de_armadura ?? 10,
                ])->values(),
            ])->filter(fn ($c) => $c['personajes']->isNotEmpty())->values();

        return view('combate', compact('enemigos', 'carpetas', 'campanas'));
    }
}

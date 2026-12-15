<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use App\Models\Personaje;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Personajes que el DM autenticado puede usar en una batalla: los suyos (los que ha creado) y los de las
 * campañas que dirige. Cada uno indica, si procede, la campaña que dirige a la que pertenece
 * (`campana_id`), que es lo que permite devolverle los PG al terminar el combate.
 */
class PersonajesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $campanas = Campana::where('dungeon_master_id', $uid)->pluck('id');

        $personajes = Personaje::query()
            ->with(['estadisticas', 'clase', 'raza', 'trucos', 'dotes', 'campanas' => fn ($q) => $q->whereIn('campanas.id', $campanas)])
            ->where(function ($q) use ($uid, $campanas) {
                $q->where('usuario_id', $uid)
                    ->orWhereHas('campanas', fn ($c) => $c->whereIn('campanas.id', $campanas));
            })
            ->orderBy('nombre')->limit(500)->get();

        return response()->json([
            'personajes' => $personajes->map(fn (Personaje $p) => ApiPresenter::personaje($p) + [
                'campana_id' => $p->campanas->first()?->id,
            ])->values(),
        ]);
    }
}

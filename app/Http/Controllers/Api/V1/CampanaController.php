<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Campañas que dirige el usuario autenticado. Las ajenas responden 404 (no se revela que existen). */
class CampanaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $campanas = Campana::where('dungeon_master_id', $request->user()->id)
            ->withCount(['personajes', 'enemigos', 'sesiones'])
            ->orderBy('nombre')->get();

        return response()->json(['campanas' => $campanas->map(fn (Campana $c) => [
            'id' => $c->id,
            'nombre' => $c->nombre,
            'estado' => $c->estado,
            'personajes' => $c->personajes_count,
            'enemigos' => $c->enemigos_count,
            'sesiones' => $c->sesiones_count,
        ])->values()]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $campana = Campana::where('id', $id)
            ->where('dungeon_master_id', $request->user()->id)
            ->with(['personajes.estadisticas', 'personajes.clase', 'personajes.raza', 'personajes.trucos', 'personajes.dotes', 'enemigos'])
            ->firstOrFail();

        $sesiones = $campana->sesiones()->orderByDesc('numero_sesion')->limit(100)->get();

        return response()->json([
            'id' => $campana->id,
            'nombre' => $campana->nombre,
            'estado' => $campana->estado,
            'personajes' => $campana->personajes->map(fn ($p) => ApiPresenter::personaje($p))->values(),
            'enemigos' => $campana->enemigos->map(fn ($e) => ApiPresenter::enemigo($e) + [
                'visible_jugadores' => (bool) $e->pivot->visible_jugadores,
                'notas_dm' => $e->pivot->notas_dm,
            ])->values(),
            'sesiones' => $sesiones->map(fn ($s) => ApiPresenter::sesion($s))->values(),
        ]);
    }
}

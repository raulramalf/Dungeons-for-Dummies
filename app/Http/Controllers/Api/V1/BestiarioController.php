<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CarpetaEnemigo;
use App\Models\Enemigo;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** El bestiario del DM autenticado (solo sus enemigos). */
class BestiarioController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $id = $request->user()->id;

        return response()->json([
            'enemigos' => Enemigo::where('usuario_id', $id)->orderBy('nombre')->limit(1000)->get()
                ->map(fn (Enemigo $e) => ApiPresenter::enemigo($e))->values(),
            'carpetas' => CarpetaEnemigo::where('usuario_id', $id)->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }
}

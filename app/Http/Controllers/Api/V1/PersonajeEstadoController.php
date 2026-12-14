<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Devuelve a la ficha web los PG con los que termina cada personaje tras un combate.
 *
 * Solo toca pg_actuales y pg_temporales (nunca el máximo ni nada más) y solo de personajes de una campaña
 * que dirige el usuario autenticado. Es todo o nada: si un personaje no pertenece a la campaña no se guarda nada.
 */
class PersonajeEstadoController extends Controller
{
    private const MAX_PERSONAJES = 30;

    public function pg(Request $request, int $id): JsonResponse
    {
        $campana = Campana::where('id', $id)->where('dungeon_master_id', $request->user()->id)->firstOrFail();

        $datos = $request->validate([
            'personajes' => ['required', 'array', 'min:1', 'max:'.self::MAX_PERSONAJES],
            'personajes.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'personajes.*.pg_actuales' => ['required', 'integer', 'min:0', 'max:99999'],
            'personajes.*.pg_temporales' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        $enviados = collect($datos['personajes'])->keyBy('id');

        $personajes = $campana->personajes()->with('estadisticas')->whereIn('personajes.id', $enviados->keys())->get()->keyBy('id');

        $ajenos = $enviados->keys()->diff($personajes->keys());
        if ($ajenos->isNotEmpty()) {
            throw ValidationException::withMessages(['personajes' => 'Algún personaje no pertenece a esta campaña.']);
        }

        $cambios = [];
        $sinFicha = [];

        DB::transaction(function () use ($enviados, $personajes, &$cambios, &$sinFicha) {
            foreach ($enviados as $pid => $nuevo) {
                $est = $personajes[$pid]->estadisticas;

                // Un personaje sin hoja de estadísticas no tiene dónde guardar los PG: se avisa, no se inventa.
                if (! $est) {
                    $sinFicha[] = $pid;

                    continue;
                }

                $antes = ['pg_actuales' => (int) $est->pg_actuales, 'pg_temporales' => (int) $est->pg_temporales];

                // Nunca por encima del máximo de la ficha (un error de la app no debe dejar PG imposibles).
                $est->pg_actuales = min((int) $nuevo['pg_actuales'], max(0, (int) $est->pg_maximos));
                // Si la app no manda temporales se conservan los de la ficha.
                if (array_key_exists('pg_temporales', $nuevo) && $nuevo['pg_temporales'] !== null) {
                    $est->pg_temporales = (int) $nuevo['pg_temporales'];
                }
                $est->save();

                $cambios[] = [
                    'id' => (int) $pid,
                    'antes' => $antes,
                    'despues' => ['pg_actuales' => (int) $est->pg_actuales, 'pg_temporales' => (int) $est->pg_temporales],
                ];
            }
        });

        return response()->json([
            'cambios' => $cambios,
            'sin_ficha' => $sinFicha,
            'personajes' => $personajes->map(fn ($p) => ApiPresenter::personaje($p->fresh(['estadisticas', 'clase', 'raza'])))->values(),
        ]);
    }
}

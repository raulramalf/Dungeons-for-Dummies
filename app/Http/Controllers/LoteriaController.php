<?php

namespace App\Http\Controllers;

use App\Models\MarcoUsuario;
use App\Models\TiradaLoteria;
use App\Support\Loteria;
use App\Support\Marcos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Lotería de marcos (de momento solo administradores). */
class LoteriaController extends Controller
{
    public function index(Request $request): View
    {
        return view('loteria.index', [
            'restantes' => Loteria::restantes($request->user()),
            'historial' => TiradaLoteria::where('usuario_id', $request->user()->id)->latest('id')->limit(8)->get(),
            'coleccion' => Marcos::disponible() ? $request->user()->marcos()->pluck('veces', 'marco')->all() : [],
            'catalogo' => Marcos::todos(),
        ]);
    }

    public function tirar(Request $request): JsonResponse
    {
        $usuario = $request->user();

        // Bloqueo por usuario para que dos clics a la vez no se salten el límite diario.
        return DB::transaction(function () use ($usuario) {
            $usuario->newQuery()->whereKey($usuario->id)->lockForUpdate()->first();
            $restantes = Loteria::restantes($usuario);
            if ($restantes === 0) {
                return response()->json(['mensaje' => 'Ya has hecho todas las tiradas de hoy. Vuelve mañana.', 'restantes' => 0], 429);
            }

            $dados = Loteria::girar();
            $rareza = Loteria::rareza($dados);
            $marco = Marcos::disponible() ? Marcos::aleatorio($rareza) : null;
            $nuevo = false;
            if ($marco) {
                $fila = MarcoUsuario::firstOrNew(['usuario_id' => $usuario->id, 'marco' => $marco['id']]);
                $nuevo = ! $fila->exists;
                $fila->veces = $nuevo ? 1 : $fila->veces + 1;
                $fila->save();
            }
            TiradaLoteria::create(['usuario_id' => $usuario->id, 'dados' => $dados, 'rareza' => $rareza] + ($marco ? ['marco' => $marco['id']] : []));

            return response()->json([
                'marco' => $marco ? Marcos::publico($marco) + ['nuevo' => $nuevo] : null,
                'dados' => $dados,
                'rareza' => $rareza,
                'nombre' => Loteria::RAREZAS[$rareza]['nombre'],
                'restantes' => $restantes === null ? null : $restantes - 1,
            ]);
        });
    }
}

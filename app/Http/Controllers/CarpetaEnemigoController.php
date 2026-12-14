<?php

namespace App\Http\Controllers;

use App\Models\CarpetaEnemigo;
use App\Models\Enemigo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CarpetaEnemigoController extends Controller
{
    private function reglas(): array
    {
        return [
            'nombre'  => ['required', 'string', 'max:255'],
            // Solo un boss tuyo
            'boss_id' => ['nullable', Rule::exists('enemigos', 'id')
                ->where('usuario_id', Auth::id())->where('es_boss', 1)],
        ];
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());

        CarpetaEnemigo::create([
            'usuario_id' => Auth::id(),
            'nombre'     => $datos['nombre'],
            'boss_id'    => $datos['boss_id'] ?? null,
        ]);

        return redirect('/enemigos')->with('success', 'Carpeta creada.');
    }

    public function update(Request $request, $id)
    {
        $carpeta = CarpetaEnemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();
        $datos = $request->validate($this->reglas());

        $carpeta->update([
            'nombre'  => $datos['nombre'],
            'boss_id' => $datos['boss_id'] ?? null,
        ]);

        return redirect('/enemigos')->with('success', 'Carpeta actualizada.');
    }

    /** Los enemigos de la carpeta no se borran: pasan a «Sin carpeta». */
    public function destroy($id)
    {
        $carpeta = CarpetaEnemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();
        $carpeta->delete();

        return redirect('/enemigos')->with('success', 'Carpeta eliminada. Sus enemigos siguen en el bestiario.');
    }

    /** Mueve un enemigo a una carpeta (o fuera de ellas con carpeta_id vacío). */
    public function mover(Request $request, $enemigo_id)
    {
        $enemigo = Enemigo::where('id', $enemigo_id)->where('usuario_id', Auth::id())->firstOrFail();

        $datos = $request->validate([
            'carpeta_id' => ['nullable', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
        ]);

        $enemigo->update(['carpeta_id' => $datos['carpeta_id'] ?? null]);

        return redirect('/enemigos')->with('success', 'Enemigo movido.');
    }
}

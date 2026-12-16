<?php

namespace App\Http\Controllers;

use App\Models\Campana;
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
            'color'     => ['nullable', Rule::in([...array_keys(CarpetaEnemigo::COLORES), 'otro'])],
            'color_hex' => ['nullable', 'required_if:color,otro', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /** Predefinido (su clave), propio (#rrggbb) o ninguno. */
    private function color(array $datos): ?string
    {
        $color = $datos['color'] ?? null;

        return $color === 'otro' ? strtolower($datos['color_hex']) : ($color ?: null);
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());

        CarpetaEnemigo::create([
            'usuario_id' => Auth::id(),
            'nombre'     => $datos['nombre'],
            'boss_id'    => $datos['boss_id'] ?? null,
            'color'      => $this->color($datos),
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
            'color'   => $this->color($datos),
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

    /** Mueve varios enemigos a la vez (selección múltiple). */
    public function moverVarios(Request $request)
    {
        $datos = $request->validate([
            'ids'        => ['required', 'array', 'max:500'],
            'ids.*'      => ['integer', Rule::exists('enemigos', 'id')->where('usuario_id', Auth::id())],
            'carpeta_id' => ['nullable', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
        ]);

        Enemigo::where('usuario_id', Auth::id())->whereIn('id', $datos['ids'])
            ->update(['carpeta_id' => $datos['carpeta_id'] ?? null]);

        return $request->expectsJson()
            ? response()->json(['movidos' => count($datos['ids'])])
            : back()->with('success', 'Enemigos movidos.');
    }

    /** Añade todos los enemigos de una carpeta a una campaña que diriges. */
    public function anadirACampana(Request $request)
    {
        $datos = $request->validate([
            'carpeta_id' => ['required', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
            'campana_id' => ['required', 'integer'],
            'carpeta_campana_id' => ['nullable', Rule::exists('carpetas_campana', 'id')->where('campana_id', $request->integer('campana_id'))],
        ]);
        $campana = Campana::where('id', $datos['campana_id'])->where('dungeon_master_id', Auth::id())->firstOrFail();

        $ids = Enemigo::where('usuario_id', Auth::id())->where('carpeta_id', $datos['carpeta_id'])->pluck('id');
        // Los que ya estaban conservan su visibilidad
        $nuevos = $ids->diff($campana->enemigos()->pluck('enemigos.id'));
        $campana->enemigos()->attach($nuevos->all(), [
            'visible_jugadores' => $request->has('visible_jugadores'),
            'carpeta_campana_id' => $datos['carpeta_campana_id'] ?? null,
        ]);

        return back()->with('success', $nuevos->isEmpty()
            ? 'Esa carpeta no tiene enemigos nuevos para la campaña.'
            : "Añadidos {$nuevos->count()} enemigos a «{$campana->nombre}».");
    }

    /** Mueve un enemigo a una carpeta (o fuera de ellas con carpeta_id vacío). */
    public function mover(Request $request, $enemigo_id)
    {
        $enemigo = Enemigo::where('id', $enemigo_id)->where('usuario_id', Auth::id())->firstOrFail();

        $datos = $request->validate([
            'carpeta_id' => ['nullable', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
        ]);

        $enemigo->update(['carpeta_id' => $datos['carpeta_id'] ?? null]);

        return $request->expectsJson()
            ? response()->json(['carpeta_id' => $enemigo->carpeta_id])
            : redirect('/enemigos')->with('success', 'Enemigo movido.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\CarpetaCampana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Carpetas de enemigos de una campaña. Solo las ve y las maneja su máster. */
class CarpetaCampanaController extends Controller
{
    public function store(Request $request, int $id)
    {
        $campana = $this->campana($id);
        $datos = $request->validate(['nombre' => ['required', 'string', 'max:80']]);

        CarpetaCampana::create([
            'campana_id' => $campana->id,
            'nombre' => $datos['nombre'],
            'orden' => (int) $campana->carpetas()->max('orden') + 1,
        ]);

        return back()->with('success', 'Carpeta creada.');
    }

    public function update(Request $request, int $id, int $carpeta)
    {
        $item = $this->campana($id)->carpetas()->findOrFail($carpeta);
        $item->update($request->validate(['nombre' => ['required', 'string', 'max:80']]));

        return back()->with('success', 'Carpeta renombrada.');
    }

    /** Sube o baja una posición. */
    public function ordenar(Request $request, int $id, int $carpeta)
    {
        $lista = $this->campana($id)->carpetas()->get()->values();
        $desde = $lista->search(fn ($c) => $c->id === $carpeta);
        abort_if($desde === false, 404);

        $hasta = $desde + ($request->input('direccion') === 'subir' ? -1 : 1);
        if (isset($lista[$hasta])) {
            [$lista[$desde], $lista[$hasta]] = [$lista[$hasta], $lista[$desde]];
            $lista->each(fn ($c, $i) => $c->update(['orden' => $i + 1]));
        }

        return back();
    }

    /** Los enemigos no se quitan de la campaña: quedan sin carpeta. */
    public function destroy(int $id, int $carpeta)
    {
        $this->campana($id)->carpetas()->findOrFail($carpeta)->delete();

        return back()->with('success', 'Carpeta eliminada. Sus enemigos siguen en la campaña.');
    }

    public function mover(Request $request, int $id, int $enemigo)
    {
        $campana = $this->campana($id);
        abort_unless($campana->enemigos()->where('enemigos.id', $enemigo)->exists(), 404);

        $destino = $request->filled('carpeta_campana_id')
            ? $campana->carpetas()->findOrFail($request->integer('carpeta_campana_id'))->id
            : null;
        $campana->enemigos()->updateExistingPivot($enemigo, ['carpeta_campana_id' => $destino]);

        return back()->with('success', 'Enemigo movido.');
    }

    private function campana(int $id): Campana
    {
        return Campana::where('id', $id)->where('dungeon_master_id', Auth::id())->firstOrFail();
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Personaje;
use App\Models\Equipo;

class EquipoController extends Controller
{
    public function store(Request $request, Personaje $personaje)
    {
        abort_unless(auth()->user()->can('update', $personaje), 403);

        $request->validate([
            'nombre' => 'required|string|max:255',
            'tipo' => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:5000',
            'rareza' => 'nullable|string|max:50',
            'magico' => 'boolean',
            'equipado' => 'boolean',
            'cantidad' => 'integer|min:1|max:100000',
            'peso' => 'nullable|numeric|min:0|max:100000',
            'valor_po' => 'nullable|integer|min:0|max:1000000000',
            'propiedades' => 'nullable|json',
        ]);

        $personaje->equipo()->create([
            'nombre' => $request->nombre,
            'tipo' => $request->tipo,
            'descripcion' => $request->descripcion,
            'rareza' => $request->rareza ?: 'común', // la columna no admite NULL
            'magico' => $request->has('magico'),
            'equipado' => $request->has('equipado'),
            'cantidad' => $request->cantidad ?? 1,
            'peso' => $request->peso,
            'valor_po' => $request->valor_po,
            'propiedades' => $request->propiedades,
        ]);

        return redirect()->route('personajes.show', $personaje)
            ->with('success', 'Equipo añadido correctamente.');
    }

    public function destroy(Personaje $personaje, Equipo $equipo)
    {
        abort_unless(auth()->user()->can('update', $personaje), 403);
        // El objeto tiene que ser de ese personaje: si no, se podría borrar el equipo de otro por su id
        abort_unless((int) $equipo->personaje_id === (int) $personaje->id, 404);

        $equipo->delete();
        return redirect()->route('personajes.show', $personaje)
            ->with('success', 'Equipo eliminado.');
    }
}
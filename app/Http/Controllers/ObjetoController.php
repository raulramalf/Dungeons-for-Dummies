<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\Objeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Armas y objetos homebrew. El máster los mete en sus campañas sin que nadie los apruebe. */
class ObjetoController extends Controller
{
    public function create()
    {
        return $this->formulario(new Objeto(['tipo' => 'arma', 'rareza' => 'común']));
    }

    public function store(Request $request)
    {
        $objeto = new Objeto($this->datos($request));
        $objeto->usuario_id = Auth::id();
        $this->ponerImagen($request, $objeto);
        $objeto->save();

        if ($request->filled('campana_id')) {
            $this->campanaMia($request->integer('campana_id'))->objetos()->syncWithoutDetaching([$objeto->id]);
        }

        return redirect()->route('homebrew.index')->with('success', "«{$objeto->nombre}» guardado.");
    }

    public function edit(int $objeto)
    {
        return $this->formulario($this->propio($objeto));
    }

    public function update(Request $request, int $objeto)
    {
        $objeto = $this->propio($objeto);
        $objeto->fill($this->datos($request));
        $this->ponerImagen($request, $objeto);
        $objeto->save();

        return redirect()->route('homebrew.index')->with('success', "«{$objeto->nombre}» guardado.");
    }

    public function destroy(int $objeto)
    {
        $objeto = $this->propio($objeto);
        $objeto->delete();
        if ($objeto->imagen) {
            Storage::disk('public')->delete($objeto->imagen);
        }

        return redirect()->route('homebrew.index')->with('success', 'Objeto eliminado.');
    }

    // ----- Campañas (solo su máster) -----

    public function anadir(Request $request, int $id)
    {
        $campana = $this->campanaMia($id);
        $objeto = $this->propio($request->integer('objeto_id'));
        $campana->objetos()->syncWithoutDetaching([$objeto->id]);

        return back()->with('success', "«{$objeto->nombre}» añadido a «{$campana->nombre}».");
    }

    public function quitar(int $id, int $objeto)
    {
        $this->campanaMia($id)->objetos()->detach($objeto);

        return back()->with('success', 'Objeto retirado de la campaña.');
    }

    public function visibilidad(int $id, int $objeto)
    {
        $campana = $this->campanaMia($id);
        $actual = $campana->objetos()->findOrFail($objeto);
        $campana->objetos()->updateExistingPivot($objeto, ['visible_jugadores' => ! $actual->pivot->visible_jugadores]);

        return back();
    }

    /** Lo mete en el inventario de un personaje de la campaña. */
    public function entregar(Request $request, int $id, int $objeto)
    {
        $campana = $this->campanaMia($id);
        $objeto = $campana->objetos()->findOrFail($objeto);
        $personaje = $campana->personajes()->findOrFail($request->integer('personaje_id'));

        $detalles = collect($objeto->datos())->except(['Tipo', 'Rareza', 'Valor'])
            ->map(fn ($v, $k) => "$k: $v")->implode(' · ');

        $personaje->equipo()->create([
            'nombre' => $objeto->nombre,
            'tipo' => $objeto->tipo,
            'descripcion' => trim($detalles . "\n" . $objeto->descripcion) ?: null,
            'rareza' => $objeto->rareza,
            'magico' => $objeto->magico,
            'requiere_sintonizacion' => $objeto->requiere_sintonizacion,
            'cantidad' => 1,
            'valor_po' => $objeto->valor_po,
        ]);

        return back()->with('success', "«{$objeto->nombre}» ya está en el inventario de {$personaje->nombre}.");
    }

    private function ponerImagen(Request $request, Objeto $objeto): void
    {
        $request->validate(['imagen' => ['nullable', 'image', 'max:2048']]);
        if (! $request->hasFile('imagen') && ! $request->boolean('quitar_imagen')) {
            return;
        }
        if ($objeto->imagen) {
            Storage::disk('public')->delete($objeto->imagen);
        }
        $objeto->imagen = $request->hasFile('imagen') ? $request->file('imagen')->store('objetos', 'public') : null;
    }

    private function propio(int $id): Objeto
    {
        return Objeto::where('usuario_id', Auth::id())->findOrFail($id);
    }

    private function campanaMia(int $id): Campana
    {
        return Campana::where('dungeon_master_id', Auth::id())->findOrFail($id);
    }

    private function formulario(Objeto $objeto)
    {
        return view('homebrew.objeto', [
            'objeto' => $objeto,
            'campanas' => Campana::where('dungeon_master_id', Auth::id())->orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    private function datos(Request $request): array
    {
        $v = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(array_keys(Objeto::TIPOS))],
            'rareza' => ['required', Rule::in(array_keys(Objeto::RAREZAS))],
            'dano' => ['nullable', 'string', 'max:30'],
            'tipo_dano' => ['nullable', 'string', 'max:30'],
            'clase_armadura' => ['nullable', 'string', 'max:30'],
            'propiedades' => ['nullable', 'string', 'max:300'],
            'valor_po' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
        ]);

        return $v + [
            // Un «objeto mágico» lo es aunque no se marque la casilla
            'magico' => $request->boolean('magico') || $v['tipo'] === 'maravilloso',
            'requiere_sintonizacion' => $request->boolean('requiere_sintonizacion'),
        ];
    }
}

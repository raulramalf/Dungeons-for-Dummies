<?php

namespace App\Http\Controllers;

use App\Models\CarpetaPersonaje;
use App\Models\Personaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CarpetaPersonajeController extends Controller
{
    private function datos(Request $request): array
    {
        $v = $request->validate([
            'nombre'    => ['required', 'string', 'max:255'],
            'color'     => ['nullable', Rule::in([...array_keys(CarpetaPersonaje::COLORES), 'otro'])],
            'color_hex' => ['nullable', 'required_if:color,otro', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $color = $v['color'] ?? null;

        return ['nombre' => $v['nombre'], 'color' => $color === 'otro' ? strtolower($v['color_hex']) : ($color ?: null)];
    }

    private function mia(int $id): CarpetaPersonaje
    {
        return CarpetaPersonaje::where('usuario_id', Auth::id())->findOrFail($id);
    }

    public function store(Request $request)
    {
        CarpetaPersonaje::create($this->datos($request) + ['usuario_id' => Auth::id()]);

        return back()->with('success', 'Carpeta creada.');
    }

    public function update(Request $request, int $id)
    {
        $this->mia($id)->update($this->datos($request));

        return back()->with('success', 'Carpeta actualizada.');
    }

    /** Los personajes de la carpeta no se borran: pasan a «Sin carpeta». */
    public function destroy(int $id)
    {
        $this->mia($id)->delete();

        return redirect()->route('personajes.index')->with('success', 'Carpeta eliminada. Sus personajes siguen en el gremio.');
    }

    /** Mueve uno o varios personajes a una carpeta (o fuera, con carpeta_id vacío). */
    public function mover(Request $request)
    {
        $datos = $request->validate([
            'ids'        => ['required', 'array', 'max:500'],
            'ids.*'      => ['integer', Rule::exists('personajes', 'id')->where('usuario_id', Auth::id())],
            'carpeta_id' => ['nullable', Rule::exists('carpetas_personajes', 'id')->where('usuario_id', Auth::id())],
        ]);

        Personaje::where('usuario_id', Auth::id())->whereIn('id', $datos['ids'])
            ->update(['carpeta_id' => $datos['carpeta_id'] ?? null]);

        return back()->with('success', count($datos['ids']) === 1 ? 'Personaje movido.' : 'Personajes movidos.');
    }
}
